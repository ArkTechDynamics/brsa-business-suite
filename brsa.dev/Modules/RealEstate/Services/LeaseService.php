<?php

namespace Modules\RealEstate\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\RealEstate\Entities\Lease;
use Modules\RealEstate\Entities\LeaseSchedule;
use Modules\RealEstate\Entities\Unit;
use Modules\RealEstate\Enums\LeaseStatus;
use Modules\RealEstate\Enums\ScheduleStatus;
use Modules\RealEstate\Enums\UnitStatus;

class LeaseService
{
    /**
     * Activate a draft lease: checks availability, marks the unit rented and builds the schedule.
     */
    public function activate(Lease $lease): void
    {
        DB::transaction(function () use ($lease) {
            $lease = Lease::with(['unit', 'tenant', 'mandate'])->lockForUpdate()->findOrFail($lease->id);

            if ($lease->status !== LeaseStatus::Draft->value) {
                throw ValidationException::withMessages(['status' => 'Seul un bail en brouillon peut être activé.']);
            }

            if ($lease->tenant?->isBlacklisted() && !in_array((int) auth()->user()?->role_id, [1, 2], true)) {
                throw ValidationException::withMessages([
                    'tenant_id' => 'Locataire en liste noire : validation de la direction requise.',
                ]);
            }

            $conflict = Lease::where('unit_id', $lease->unit_id)
                ->where('status', LeaseStatus::Active->value)
                ->whereKeyNot($lease->id)
                ->lockForUpdate()
                ->first();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'unit_id' => 'Ce lot possède déjà un bail actif (' . $conflict->code . ').',
                ]);
            }

            $lease->update([
                'status' => LeaseStatus::Active->value,
                'signed_at' => $lease->signed_at ?? today(),
            ]);

            Unit::whereKey($lease->unit_id)->update(['status' => UnitStatus::Rented->value]);

            $this->generateSchedules($lease);

            app(CommissionService::class)->onLeaseActivated($lease->fresh(['mandate']));
            app(\Modules\RealEstate\Services\Accounting\RealEstateAccountingService::class)
                ->postLeaseDeposit($lease->fresh());
        });
    }

    /**
     * Generate the monthly schedule for the lease period (idempotent per period).
     */
    public function generateSchedules(Lease $lease, ?Carbon $from = null): int
    {
        $lease->loadMissing('tax');

        $cursor = ($from ?? $lease->start_date)->copy()->startOfDay();
        $end = $lease->end_date->copy()->startOfDay();
        $created = 0;
        $guard = 0;

        while ($cursor->lte($end) && $guard < 600) {
            $guard++;

            $periodStart = $cursor->copy();
            $periodEnd = $cursor->copy()->addMonthNoOverflow()->subDay();
            if ($periodEnd->gt($end)) {
                $periodEnd = $end->copy();
            }

            $dueDate = $periodStart->copy()->startOfMonth()
                ->addDays(min(max((int) $lease->payment_day, 1), 28) - 1);
            if ($dueDate->lt($periodStart)) {
                $dueDate = $periodStart->copy();
            }

            $rent = (float) $lease->rent_amount;
            $charges = (float) $lease->charges_amount;
            $tax = 0.0;
            if ($lease->vat_applicable && $lease->tax) {
                $tax = round(($rent + $charges) * ((float) $lease->tax->rate / 100), 4);
            }

            $schedule = LeaseSchedule::firstOrCreate(
                ['lease_id' => $lease->id, 'period_start' => $periodStart->toDateString()],
                [
                    'period_end' => $periodEnd->toDateString(),
                    'due_date' => $dueDate->toDateString(),
                    'rent_amount' => $rent,
                    'charges_amount' => $charges,
                    'tax_amount' => $tax,
                    'total_amount' => round($rent + $charges + $tax, 4),
                    'status' => ScheduleStatus::Pending->value,
                    'generated_at' => now(),
                ]
            );

            if ($schedule->wasRecentlyCreated) {
                $created++;
            }

            $cursor = $cursor->copy()->addMonthNoOverflow();
        }

        return $created;
    }

    /**
     * Renew a lease by extending its end date and generating the missing schedule periods.
     */
    public function renew(Lease $lease, ?Carbon $newEndDate = null, ?float $newRent = null): void
    {
        DB::transaction(function () use ($lease, $newEndDate, $newRent) {
            $lease = Lease::lockForUpdate()->findOrFail($lease->id);

            if (!in_array($lease->status, [LeaseStatus::Active->value, LeaseStatus::RenewalDue->value], true)) {
                throw ValidationException::withMessages(['status' => 'Seul un bail actif peut être renouvelé.']);
            }

            $oldEnd = $lease->end_date->copy();
            $target = $newEndDate ?? $oldEnd->copy()->addYear();

            if ($target->lte($oldEnd)) {
                throw ValidationException::withMessages(['end_date' => 'La nouvelle date de fin doit être postérieure à l\'ancienne.']);
            }

            $lease->update([
                'end_date' => $target->toDateString(),
                'status' => LeaseStatus::Active->value,
                'rent_amount' => $newRent ?? $lease->rent_amount,
            ]);

            $this->generateSchedules($lease->fresh(), $oldEnd->copy()->addDay());
        });
    }

    /**
     * Terminate a lease: future unbilled periods are cancelled and the unit is released.
     */
    public function terminate(Lease $lease, Carbon $date, ?string $reason = null): void
    {
        DB::transaction(function () use ($lease, $date, $reason) {
            $lease = Lease::lockForUpdate()->findOrFail($lease->id);

            if (in_array($lease->status, [LeaseStatus::Terminated->value, LeaseStatus::Cancelled->value, LeaseStatus::Expired->value], true)) {
                throw ValidationException::withMessages(['status' => 'Ce bail est déjà clôturé.']);
            }

            $lease->update([
                'status' => LeaseStatus::Terminated->value,
                'termination_date' => $date->toDateString(),
                'termination_reason' => $reason,
            ]);

            LeaseSchedule::where('lease_id', $lease->id)
                ->whereIn('status', [ScheduleStatus::Pending->value, ScheduleStatus::Late->value])
                ->where('period_start', '>=', $date->toDateString())
                ->update(['status' => ScheduleStatus::Cancelled->value]);

            $otherActive = Lease::where('unit_id', $lease->unit_id)
                ->where('status', LeaseStatus::Active->value)
                ->whereKeyNot($lease->id)
                ->exists();

            if (!$otherActive) {
                Unit::whereKey($lease->unit_id)->update(['status' => UnitStatus::Available->value]);
            }
        });
    }

    /**
     * Flag active leases that are within 90 days of their end date.
     */
    public function flagRenewalsDue(): int
    {
        return Lease::where('status', LeaseStatus::Active->value)
            ->whereDate('end_date', '<=', now()->addDays(90)->toDateString())
            ->whereDate('end_date', '>=', today()->toDateString())
            ->update(['status' => LeaseStatus::RenewalDue->value]);
    }
}

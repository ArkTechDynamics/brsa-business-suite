<?php

namespace Modules\RealEstate\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\RealEstate\Entities\MaintenanceRequest;
use Modules\RealEstate\Entities\Mandate;
use Modules\RealEstate\Entities\Owner;
use Modules\RealEstate\Entities\OwnerPayout;
use Modules\RealEstate\Entities\OwnerStatement;
use Modules\RealEstate\Entities\RentInvoice;
use Modules\RealEstate\Entities\Unit;
use Modules\RealEstate\Enums\MaintenanceStatus;
use Modules\RealEstate\Enums\OwnerStatementStatus;
use Modules\RealEstate\Enums\PayoutStatus;

class OwnerStatementService
{
    /**
     * Build an owner statement for a period from collected rents, management fees and repairs.
     */
    public function generate(Owner $owner, Carbon $periodStart, Carbon $periodEnd, float $taxWithheld = 0): OwnerStatement
    {
        return DB::transaction(function () use ($owner, $periodStart, $periodEnd, $taxWithheld) {
            $existing = OwnerStatement::where('owner_id', $owner->id)
                ->whereDate('period_start', $periodStart->toDateString())
                ->whereDate('period_end', $periodEnd->toDateString())
                ->where('status', '!=', OwnerStatementStatus::Cancelled->value)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'period' => 'Un relevé existe déjà pour cette période (' . $existing->code . ').',
                ]);
            }

            $invoices = RentInvoice::with('lease')
                ->whereHas('lease', fn ($query) => $query->where('owner_id', $owner->id))
                ->whereIn('status', ['paid', 'partially_paid'])
                ->whereBetween('period_start', [$periodStart->toDateString(), $periodEnd->toDateString()])
                ->get();

            $gross = round((float) $invoices->sum('paid_amount'), 4);

            if ($gross <= 0 && $taxWithheld <= 0) {
                throw ValidationException::withMessages([
                    'period' => 'Aucun loyer encaissé sur la période pour ce propriétaire.',
                ]);
            }

            $mandate = Mandate::where('owner_id', $owner->id)
                ->where('mandate_type', 'management')
                ->where('status', 'active')
                ->latest('id')
                ->first();

            $feeRate = $mandate?->commission_rate !== null
                ? (float) $mandate->commission_rate
                : app(SettingsService::class)->managementFeeRate();
            $fees = round($gross * $feeRate, 4);

            $unitIds = Unit::whereHas('property', fn ($query) => $query->where('owner_id', $owner->id))->pluck('id');

            $repairs = MaintenanceRequest::whereIn('unit_id', $unitIds)
                ->where('status', MaintenanceStatus::Completed->value)
                ->whereBetween('completed_at', [$periodStart->copy()->startOfDay(), $periodEnd->copy()->endOfDay()])
                ->get();
            $repairTotal = round((float) $repairs->sum('actual_cost'), 4);

            $net = round($gross - $fees - $repairTotal - $taxWithheld, 4);

            $statement = OwnerStatement::create([
                'code' => app(ReferenceService::class)->next('owner_statement'),
                'owner_id' => $owner->id,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'gross_rent' => $gross,
                'management_fees' => $fees,
                'other_charges' => $repairTotal,
                'tax_withheld' => $taxWithheld,
                'net_payable' => $net,
                'status' => OwnerStatementStatus::Draft->value,
                'created_by' => auth()->id(),
            ]);

            foreach ($invoices as $invoice) {
                $statement->lines()->create([
                    'line_type' => 'rent',
                    'reference_type' => 'rent_invoice',
                    'reference_id' => $invoice->id,
                    'label' => 'Loyer ' . $invoice->code . ' (' . $invoice->period_start->format('d/m/Y')
                        . ' - ' . $invoice->period_end->format('d/m/Y') . ')',
                    'debit' => 0,
                    'credit' => $invoice->paid_amount,
                    'amount' => $invoice->paid_amount,
                ]);
            }

            if ($fees > 0) {
                $statement->lines()->create([
                    'line_type' => 'commission',
                    'reference_type' => 'mandate',
                    'reference_id' => $mandate?->id,
                    'label' => 'Honoraires de gérance (' . rtrim(rtrim(number_format($feeRate * 100, 2, ',', ' '), '0'), ',') . ' %)',
                    'debit' => $fees,
                    'credit' => 0,
                    'amount' => -$fees,
                ]);
            }

            foreach ($repairs as $repair) {
                $statement->lines()->create([
                    'line_type' => 'repair',
                    'reference_type' => 'maintenance_request',
                    'reference_id' => $repair->id,
                    'label' => 'Travaux : ' . $repair->title,
                    'debit' => $repair->actual_cost,
                    'credit' => 0,
                    'amount' => -(float) $repair->actual_cost,
                ]);
            }

            if ($taxWithheld > 0) {
                $statement->lines()->create([
                    'line_type' => 'tax',
                    'reference_type' => null,
                    'reference_id' => null,
                    'label' => 'Retenue fiscale',
                    'debit' => $taxWithheld,
                    'credit' => 0,
                    'amount' => -$taxWithheld,
                ]);
            }

            return $statement;
        });
    }

    public function generateForAll(Carbon $periodStart, Carbon $periodEnd, float $taxWithheld = 0): int
    {
        $ownerIds = RentInvoice::query()
            ->whereHas('lease')
            ->whereIn('status', ['paid', 'partially_paid'])
            ->whereBetween('period_start', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->with('lease')
            ->get()
            ->pluck('lease.owner_id')
            ->filter()
            ->unique();

        $count = 0;
        foreach (Owner::whereIn('id', $ownerIds)->get() as $owner) {
            try {
                $this->generate($owner, $periodStart, $periodEnd, $taxWithheld);
                $count++;
            } catch (ValidationException $exception) {
                // Owner already has a statement for this period or no collectable rent.
                continue;
            }
        }

        return $count;
    }

    public function approve(OwnerStatement $statement): void
    {
        DB::transaction(function () use ($statement) {
            $statement = OwnerStatement::lockForUpdate()->findOrFail($statement->id);

            if ($statement->status !== OwnerStatementStatus::Draft->value) {
                throw ValidationException::withMessages(['status' => 'Seul un relevé en brouillon peut être approuvé.']);
            }

            $statement->update([
                'status' => OwnerStatementStatus::Approved->value,
                'approved_at' => now(),
            ]);

            app(\Modules\RealEstate\Services\Accounting\RealEstateAccountingService::class)
                ->postOwnerStatement($statement->fresh());
        });
    }

    public function payout(OwnerStatement $statement, array $data): OwnerPayout
    {
        return DB::transaction(function () use ($statement, $data) {
            $statement = OwnerStatement::lockForUpdate()->findOrFail($statement->id);

            if ($statement->status !== OwnerStatementStatus::Approved->value) {
                throw ValidationException::withMessages(['status' => 'Le relevé doit être approuvé avant reversement.']);
            }

            if ((float) $statement->net_payable <= 0) {
                throw ValidationException::withMessages(['amount' => 'Le net à reverser doit être positif.']);
            }

            $status = $data['status'] ?? PayoutStatus::Paid->value;

            $payout = OwnerPayout::create([
                'code' => app(ReferenceService::class)->next('owner_payout'),
                'owner_id' => $statement->owner_id,
                'statement_id' => $statement->id,
                'payout_date' => $data['payout_date'] ?? today()->toDateString(),
                'amount' => $statement->net_payable,
                'payment_method' => $data['payment_method'] ?? 'bank',
                'bank_reference' => $data['bank_reference'] ?? null,
                'status' => $status,
                'accounting_status' => 'pending',
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            if ($status === PayoutStatus::Paid->value) {
                $statement->update([
                    'status' => OwnerStatementStatus::Paid->value,
                    'paid_at' => now(),
                ]);
            }

            app(\Modules\RealEstate\Services\Accounting\RealEstateAccountingService::class)
                ->postOwnerPayout($payout->fresh());

            return $payout;
        });
    }
}

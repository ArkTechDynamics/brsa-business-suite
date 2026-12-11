<?php

namespace Modules\RealEstate\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\RealEstate\Entities\Lease;
use Modules\RealEstate\Entities\LeaseSchedule;
use Modules\RealEstate\Entities\RentInvoice;
use Modules\RealEstate\Entities\RentPayment;
use Modules\RealEstate\Entities\Reminder;
use Modules\RealEstate\Enums\LeaseStatus;
use Modules\RealEstate\Enums\RentInvoiceStatus;
use Modules\RealEstate\Enums\ScheduleStatus;

class RentService
{
    /**
     * Create rent invoices for every due, unbilled schedule.
     */
    public function generateInvoices(?Carbon $until = null, ?Lease $lease = null): int
    {
        $until = $until ? $until->copy() : now();

        // Mark overdue schedules as late before billing.
        LeaseSchedule::where('status', ScheduleStatus::Pending->value)
            ->whereDate('due_date', '<', today()->toDateString())
            ->update(['status' => ScheduleStatus::Late->value]);

        $candidates = LeaseSchedule::query()
            ->whereIn('status', [ScheduleStatus::Pending->value, ScheduleStatus::Late->value])
            ->whereDate('due_date', '<=', $until->toDateString())
            ->whereHas('lease', function ($query) use ($lease) {
                $query->whereIn('status', [LeaseStatus::Active->value, LeaseStatus::RenewalDue->value]);
                if ($lease) {
                    $query->whereKey($lease->id);
                }
            })
            ->orderBy('due_date')
            ->pluck('id');

        $count = 0;
        foreach ($candidates as $id) {
            if (DB::transaction(fn () => $this->createInvoiceForSchedule((int) $id)) !== null) {
                $count++;
            }
        }

        return $count;
    }

    public function createInvoiceForSchedule(int $scheduleId): ?RentInvoice
    {
        $schedule = LeaseSchedule::with('lease.tenant')->lockForUpdate()->find($scheduleId);

        if (!$schedule || !in_array($schedule->status, [ScheduleStatus::Pending->value, ScheduleStatus::Late->value], true)) {
            return null;
        }

        $alreadyBilled = RentInvoice::where('schedule_id', $schedule->id)
            ->where('status', '!=', RentInvoiceStatus::Cancelled->value)
            ->exists();

        if ($alreadyBilled) {
            return null;
        }

        $lease = $schedule->lease;
        if (!$lease) {
            return null;
        }

        $invoice = RentInvoice::create([
            'code' => app(ReferenceService::class)->next('rent_invoice'),
            'lease_id' => $lease->id,
            'schedule_id' => $schedule->id,
            'customer_id' => $lease->tenant?->customer_id,
            'invoice_date' => today()->toDateString(),
            'due_date' => $schedule->due_date->toDateString(),
            'period_start' => $schedule->period_start->toDateString(),
            'period_end' => $schedule->period_end->toDateString(),
            'rent_amount' => $schedule->rent_amount,
            'charges_amount' => $schedule->charges_amount,
            'tax_amount' => $schedule->tax_amount,
            'total_amount' => $schedule->total_amount,
            'paid_amount' => 0,
            'status' => RentInvoiceStatus::Draft->value,
            'created_by' => auth()->id(),
        ]);

        $schedule->update([
            'status' => ScheduleStatus::Invoiced->value,
            'rent_invoice_id' => $invoice->id,
            'generated_at' => now(),
        ]);

        return $invoice;
    }

    public function post(RentInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice = RentInvoice::lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status !== RentInvoiceStatus::Draft->value) {
                throw ValidationException::withMessages(['status' => 'Seule une facture en brouillon peut être émise.']);
            }

            $invoice->update([
                'status' => RentInvoiceStatus::Posted->value,
                'posted_at' => now(),
            ]);

            app(\Modules\RealEstate\Services\Accounting\RealEstateAccountingService::class)
                ->postRentInvoice($invoice->fresh());
        });
    }

    public function recordPayment(RentInvoice $invoice, array $data): RentPayment
    {
        return DB::transaction(function () use ($invoice, $data) {
            $invoice = RentInvoice::lockForUpdate()->findOrFail($invoice->id);

            if (in_array($invoice->status, [RentInvoiceStatus::Cancelled->value, RentInvoiceStatus::Paid->value], true)) {
                throw ValidationException::withMessages(['amount' => 'Cette facture ne peut plus recevoir de paiement.']);
            }

            if ($invoice->status === RentInvoiceStatus::Draft->value) {
                throw ValidationException::withMessages(['amount' => 'La facture doit être émise avant tout encaissement.']);
            }

            $amount = round((float) $data['amount'], 4);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Le montant doit être supérieur à zéro.']);
            }

            if ($amount > $invoice->balance() + 0.0001) {
                throw ValidationException::withMessages([
                    'amount' => 'Le montant dépasse le solde restant (' . number_format($invoice->balance(), 0, ',', ' ') . ' FCFA).',
                ]);
            }

            $payment = RentPayment::create([
                'rent_invoice_id' => $invoice->id,
                'payment_id' => $data['payment_id'] ?? null,
                'amount' => $amount,
                'payment_date' => $data['payment_date'] ?? today()->toDateString(),
                'payment_method' => $data['payment_method'] ?? 'cash',
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $paid = (float) RentPayment::where('rent_invoice_id', $invoice->id)->sum('amount');
            $status = $paid + 0.0001 >= (float) $invoice->total_amount
                ? RentInvoiceStatus::Paid->value
                : RentInvoiceStatus::PartiallyPaid->value;

            $invoice->update(['paid_amount' => $paid, 'status' => $status]);

            if ($invoice->schedule_id) {
                LeaseSchedule::whereKey($invoice->schedule_id)->update([
                    'status' => $status === RentInvoiceStatus::Paid->value
                        ? ScheduleStatus::Paid->value
                        : ScheduleStatus::PartiallyPaid->value,
                ]);
            }

            if ($status === RentInvoiceStatus::Paid->value && !$invoice->quittance_no) {
                $this->issueQuittance($invoice->fresh(), 'Quittance émise automatiquement après encaissement intégral.');
            }

            app(\Modules\RealEstate\Services\Accounting\RealEstateAccountingService::class)
                ->postRentPayment($payment->fresh());

            return $payment;
        });
    }

    public function issueQuittance(RentInvoice $invoice, ?string $note = null): void
    {
        DB::transaction(function () use ($invoice, $note) {
            $invoice = RentInvoice::lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->quittance_no) {
                return;
            }

            $directionOverride = in_array((int) auth()->user()?->role_id, [1, 2], true);
            if (!$invoice->isPaid() && !$directionOverride) {
                throw ValidationException::withMessages([
                    'quittance' => 'La quittance n\'est délivrée qu\'après encaissement intégral (accord de la direction requis sinon).',
                ]);
            }

            $note = $note ?: ($invoice->isPaid()
                ? 'Quittance émise après encaissement intégral.'
                : 'Quittance émise avec accord de la direction.');

            $invoice->update([
                'quittance_no' => app(ReferenceService::class)->next('quittance'),
                'notes' => trim(($invoice->notes ? $invoice->notes . "\n" : '') . $note),
            ]);
        });
    }

    public function registerReminder(RentInvoice $invoice, array $data): Reminder
    {
        $markSent = (bool) ($data['mark_sent'] ?? false);

        return Reminder::create([
            'rent_invoice_id' => $invoice->id,
            'level' => (int) ($data['level'] ?? 1),
            'channel' => $data['channel'] ?? 'email',
            'status' => $markSent ? 'sent' : 'planned',
            'sent_at' => $markSent ? now() : null,
            'notes' => $data['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);
    }
}

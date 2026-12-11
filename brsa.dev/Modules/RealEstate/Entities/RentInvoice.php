<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\RealEstate\Enums\RentInvoiceStatus;

class RentInvoice extends Model
{
    use SoftDeletes;

    protected $table = 'realestate_rent_invoices';

    protected $fillable = [
        'code', 'lease_id', 'schedule_id', 'customer_id', 'invoice_date', 'due_date',
        'period_start', 'period_end', 'rent_amount', 'charges_amount', 'tax_amount',
        'total_amount', 'paid_amount', 'status', 'sale_id', 'quittance_no',
        'quittance_document_id', 'posted_at', 'notes', 'created_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'period_start' => 'date',
        'period_end' => 'date',
        'posted_at' => 'datetime',
        'rent_amount' => 'decimal:4',
        'charges_amount' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'total_amount' => 'decimal:4',
        'paid_amount' => 'decimal:4',
    ];

    public function lease()
    {
        return $this->belongsTo(Lease::class, 'lease_id');
    }

    public function schedule()
    {
        return $this->belongsTo(LeaseSchedule::class, 'schedule_id');
    }

    public function customer()
    {
        return $this->belongsTo(\App\Models\Customer::class, 'customer_id');
    }

    public function sale()
    {
        return $this->belongsTo(\App\Models\Sale::class, 'sale_id');
    }

    public function payments()
    {
        return $this->hasMany(RentPayment::class, 'rent_invoice_id')->latest('id');
    }

    public function reminders()
    {
        return $this->hasMany(Reminder::class, 'rent_invoice_id')->latest('id');
    }

    public function statusEnum(): RentInvoiceStatus
    {
        return RentInvoiceStatus::tryFrom($this->status) ?? RentInvoiceStatus::Draft;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    public function balance(): float
    {
        return max(0, (float) $this->total_amount - (float) $this->paid_amount);
    }

    public function isPaid(): bool
    {
        return $this->status === RentInvoiceStatus::Paid->value
            || ((float) $this->paid_amount >= (float) $this->total_amount && (float) $this->total_amount > 0);
    }

    public function isLate(): bool
    {
        return in_array($this->status, ['posted', 'partially_paid'], true)
            && $this->due_date
            && $this->due_date->lt(today());
    }

    public function daysLate(): int
    {
        if (!$this->due_date || !$this->isLate()) {
            return 0;
        }

        return (int) $this->due_date->diffInDays(today());
    }
}

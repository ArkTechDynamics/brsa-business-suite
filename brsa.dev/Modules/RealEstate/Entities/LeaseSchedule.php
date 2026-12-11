<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\RealEstate\Enums\ScheduleStatus;

class LeaseSchedule extends Model
{
    protected $table = 'realestate_lease_schedules';

    protected $fillable = [
        'lease_id', 'period_start', 'period_end', 'due_date', 'rent_amount', 'charges_amount',
        'tax_amount', 'total_amount', 'status', 'rent_invoice_id', 'generated_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'due_date' => 'date',
        'generated_at' => 'datetime',
        'rent_amount' => 'decimal:4',
        'charges_amount' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'total_amount' => 'decimal:4',
    ];

    public function lease()
    {
        return $this->belongsTo(Lease::class, 'lease_id');
    }

    public function rentInvoice()
    {
        return $this->hasOne(RentInvoice::class, 'schedule_id');
    }

    public function statusEnum(): ScheduleStatus
    {
        return ScheduleStatus::tryFrom($this->status) ?? ScheduleStatus::Pending;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    public function isBilled(): bool
    {
        return $this->rent_invoice_id !== null;
    }
}

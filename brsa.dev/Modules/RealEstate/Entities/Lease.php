<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\RealEstate\Enums\LeaseStatus;

class Lease extends Model
{
    use SoftDeletes;

    protected $table = 'realestate_leases';

    protected $fillable = [
        'code', 'unit_id', 'tenant_id', 'owner_id', 'mandate_id', 'lease_type', 'start_date',
        'end_date', 'signed_at', 'rent_amount', 'charges_amount', 'deposit_amount', 'payment_day',
        'indexation_rate', 'vat_applicable', 'tax_id', 'notice_period_days', 'status',
        'termination_date', 'termination_reason', 'document_id', 'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'signed_at' => 'date',
        'termination_date' => 'date',
        'rent_amount' => 'decimal:4',
        'charges_amount' => 'decimal:4',
        'deposit_amount' => 'decimal:4',
        'indexation_rate' => 'decimal:4',
        'vat_applicable' => 'bool',
    ];

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function mandate()
    {
        return $this->belongsTo(Mandate::class, 'mandate_id');
    }

    public function tax()
    {
        return $this->belongsTo(\App\Models\Tax::class, 'tax_id');
    }

    public function schedules()
    {
        return $this->hasMany(LeaseSchedule::class, 'lease_id')->orderBy('period_start');
    }

    public function invoices()
    {
        return $this->hasMany(RentInvoice::class, 'lease_id');
    }

    public function inspections()
    {
        return $this->hasMany(Inspection::class, 'lease_id');
    }

    public function statusEnum(): LeaseStatus
    {
        return LeaseStatus::tryFrom($this->status) ?? LeaseStatus::Draft;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    public function typeLabel(): string
    {
        return config('realestate.lease_types.' . $this->lease_type, $this->lease_type);
    }

    public function monthlyTotal(): float
    {
        return (float) $this->rent_amount + (float) $this->charges_amount;
    }
}

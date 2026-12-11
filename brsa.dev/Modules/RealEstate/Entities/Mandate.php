<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\RealEstate\Enums\MandateStatus;

class Mandate extends Model
{
    use SoftDeletes;

    protected $table = 'realestate_mandates';

    protected $fillable = [
        'code', 'owner_id', 'property_id', 'unit_id', 'mandate_type', 'is_exclusive',
        'commission_type', 'commission_rate', 'commission_fixed_amount', 'start_date', 'end_date',
        'status', 'signed_at', 'document_id', 'notes', 'created_by',
    ];

    protected $casts = [
        'is_exclusive' => 'bool',
        'commission_rate' => 'decimal:4',
        'commission_fixed_amount' => 'decimal:4',
        'start_date' => 'date',
        'end_date' => 'date',
        'signed_at' => 'date',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function leases()
    {
        return $this->hasMany(Lease::class, 'mandate_id');
    }

    public function commissions()
    {
        return $this->hasMany(Commission::class, 'mandate_id');
    }

    public function statusEnum(): MandateStatus
    {
        return MandateStatus::tryFrom($this->status) ?? MandateStatus::Draft;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    public function typeLabel(): string
    {
        return config('realestate.mandate_types.' . $this->mandate_type, $this->mandate_type);
    }

    public function commissionLabel(): string
    {
        if ($this->commission_type === 'fixed') {
            return number_format((float) $this->commission_fixed_amount, 0, ',', ' ') . ' FCFA';
        }

        return rtrim(rtrim(number_format((float) $this->commission_rate * 100, 2, ',', ' '), '0'), ',') . ' %';
    }
}

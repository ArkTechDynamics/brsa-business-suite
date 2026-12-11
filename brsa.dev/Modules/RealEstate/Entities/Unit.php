<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\RealEstate\Enums\UnitStatus;

class Unit extends Model
{
    use SoftDeletes;

    protected $table = 'realestate_units';

    protected $fillable = [
        'property_id', 'code', 'name', 'unit_type', 'floor', 'area_sqm', 'rooms', 'bathrooms',
        'capacity', 'rent_amount', 'charges_amount', 'deposit_amount', 'sale_price', 'status',
        'description', 'created_by',
    ];

    protected $casts = [
        'area_sqm' => 'decimal:2',
        'rent_amount' => 'decimal:4',
        'charges_amount' => 'decimal:4',
        'deposit_amount' => 'decimal:4',
        'sale_price' => 'decimal:4',
    ];

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function leases()
    {
        return $this->hasMany(Lease::class, 'unit_id');
    }

    public function activeLease()
    {
        return $this->hasOne(Lease::class, 'unit_id')->where('status', 'active');
    }

    public function maintenanceRequests()
    {
        return $this->hasMany(MaintenanceRequest::class, 'unit_id');
    }

    public function statusEnum(): UnitStatus
    {
        return UnitStatus::tryFrom($this->status) ?? UnitStatus::Available;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    public function typeLabel(): string
    {
        return config('realestate.unit_types.' . $this->unit_type, $this->unit_type);
    }

    public function fullName(): string
    {
        return ($this->property?->name ? $this->property->name . ' · ' : '') . $this->name;
    }
}

<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Owner extends Model
{
    use SoftDeletes;

    protected $table = 'realestate_owners';

    protected $fillable = [
        'code', 'customer_id', 'owner_type', 'name', 'company_name', 'phone', 'email',
        'address', 'city', 'country_id', 'tax_id', 'id_number', 'bank_name', 'bank_account',
        'iban', 'status', 'notes', 'created_by',
    ];

    public function customer()
    {
        return $this->belongsTo(\App\Models\Customer::class, 'customer_id');
    }

    public function country()
    {
        return $this->belongsTo(\App\Models\Country::class, 'country_id');
    }

    public function properties()
    {
        return $this->hasMany(Property::class, 'owner_id');
    }

    public function mandates()
    {
        return $this->hasMany(Mandate::class, 'owner_id');
    }

    public function leases()
    {
        return $this->hasMany(Lease::class, 'owner_id');
    }

    public function statements()
    {
        return $this->hasMany(OwnerStatement::class, 'owner_id');
    }

    public function payouts()
    {
        return $this->hasMany(OwnerPayout::class, 'owner_id');
    }

    public function displayName(): string
    {
        return $this->company_name ?: $this->name;
    }

    public function statusLabel(): string
    {
        return $this->status === 'active' ? 'Actif' : 'Inactif';
    }
}

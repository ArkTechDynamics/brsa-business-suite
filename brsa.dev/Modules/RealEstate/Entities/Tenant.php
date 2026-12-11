<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $table = 'realestate_tenants';

    protected $fillable = [
        'code', 'customer_id', 'tenant_type', 'name', 'company_name', 'phone', 'email',
        'id_number', 'tax_id', 'address', 'status', 'notes',
    ];

    public function customer()
    {
        return $this->belongsTo(\App\Models\Customer::class, 'customer_id');
    }

    public function leases()
    {
        return $this->hasMany(Lease::class, 'tenant_id');
    }

    public function rentInvoices()
    {
        return $this->hasManyThrough(RentInvoice::class, Lease::class, 'tenant_id', 'lease_id', 'id', 'id');
    }

    public function displayName(): string
    {
        return $this->company_name ?: $this->name;
    }

    public function isBlacklisted(): bool
    {
        return $this->status === 'blacklisted';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'active' => 'Actif',
            'blacklisted' => 'Liste noire',
            'inactive' => 'Inactif',
            default => $this->status,
        };
    }
}

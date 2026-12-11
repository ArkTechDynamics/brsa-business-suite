<?php

namespace App\Tenancy\Models;

use App\Tenancy\TenantStatus;

/**
 * Tenant enregistré dans la base centrale.
 *
 * L'identifiant est une chaîne immuable (slug DNS), jamais un entier : il sert
 * de préfixe de base et de connexion. Le statut est la source de vérité pour
 * décider si la base du tenant peut servir du trafic.
 */
class Tenant extends CentralModel
{
    protected $table = 'tenants';

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'name', 'company_name', 'email', 'phone', 'database', 'plan_id',
        'status', 'trial_ends_at', 'subscription_ends_at', 'settings',
    ];

    protected $casts = [
        'settings' => 'array',
        'trial_ends_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
    ];

    public function statusEnum(): TenantStatus
    {
        return TenantStatus::tryFrom((string) $this->status) ?? TenantStatus::Pending;
    }

    public function domains()
    {
        return $this->hasMany(TenantDomain::class, 'tenant_id');
    }

    public function primaryDomain()
    {
        return $this->hasOne(TenantDomain::class, 'tenant_id')->where('is_primary', true);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'tenant_id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'tenant_id');
    }

    public function provisioningRuns()
    {
        return $this->hasMany(ProvisioningRun::class, 'tenant_id');
    }
}

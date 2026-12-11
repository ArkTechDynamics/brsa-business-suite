<?php

namespace App\Tenancy\Models;

use App\Tenancy\TenantDomain as TenantDomainValue;

/**
 * Domaine (hôte) rattaché à un tenant.
 *
 * Un domaine ne peut pointer que vers un seul tenant : l'unicité est garantie
 * par la base centrale.
 */
class TenantDomain extends CentralModel
{
    protected $table = 'tenant_domains';

    protected $fillable = ['tenant_id', 'domain', 'is_primary', 'verified_at'];

    protected $casts = [
        'is_primary' => 'bool',
        'verified_at' => 'datetime',
    ];

    public function setDomainAttribute(?string $value): void
    {
        $this->attributes['domain'] = TenantDomainValue::normalize((string) $value);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}

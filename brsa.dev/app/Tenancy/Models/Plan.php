<?php

namespace App\Tenancy\Models;

/**
 * Offre commerciale du catalogue BRSA (7 offres).
 *
 * Les modules/fonctionnalités/quotas sont stockés en JSON : une offre peut
 * évoluer sans redéploiement, et une modification crée une nouvelle version.
 */
class Plan extends CentralModel
{
    protected $table = 'plans';

    protected $fillable = [
        'code', 'name', 'price_monthly', 'price_yearly', 'currency',
        'modules', 'features', 'limits', 'is_active', 'version',
    ];

    protected $casts = [
        'modules' => 'array',
        'features' => 'array',
        'limits' => 'array',
        'is_active' => 'bool',
        'price_monthly' => 'float',
        'price_yearly' => 'float',
    ];

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }
}

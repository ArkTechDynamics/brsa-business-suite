<?php

namespace App\Tenancy\Models;

/**
 * Abonnement d'un tenant à une offre.
 *
 * Un seul abonnement actif à la fois par tenant (règle applicative vérifiée
 * par le service d'abonnement, pas par la base).
 */
class Subscription extends CentralModel
{
    protected $table = 'subscriptions';

    protected $fillable = [
        'tenant_id', 'plan_id', 'status', 'billing_cycle',
        'starts_at', 'ends_at', 'trial_ends_at', 'cancelled_at',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }
}

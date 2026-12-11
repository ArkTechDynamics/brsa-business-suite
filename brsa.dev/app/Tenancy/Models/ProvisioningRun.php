<?php

namespace App\Tenancy\Models;

class ProvisioningRun extends CentralModel
{
    protected $table = 'provisioning_runs';

    protected $fillable = ['tenant_id', 'step', 'status', 'error', 'started_at', 'finished_at'];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}

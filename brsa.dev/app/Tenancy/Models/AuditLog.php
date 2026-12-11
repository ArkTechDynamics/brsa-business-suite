<?php

namespace App\Tenancy\Models;

/**
 * Journal immuable des actions centrales (création, suspension, impersonation…).
 */
class AuditLog extends CentralModel
{
    protected $table = 'audit_logs';

    public $timestamps = false;

    protected $fillable = [
        'tenant_id', 'actor_type', 'actor_id', 'action', 'ip', 'user_agent', 'payload', 'created_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'created_at' => 'datetime',
    ];
}

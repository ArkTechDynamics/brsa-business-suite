<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\RealEstate\Enums\MaintenanceStatus;

class MaintenanceRequest extends Model
{
    protected $table = 'realestate_maintenance_requests';

    protected $fillable = [
        'unit_id', 'lease_id', 'tenant_id', 'title', 'description', 'priority', 'reported_at',
        'assigned_supplier_id', 'estimated_cost', 'actual_cost', 'status', 'completed_at', 'expense_id',
    ];

    protected $casts = [
        'reported_at' => 'date',
        'completed_at' => 'datetime',
        'estimated_cost' => 'decimal:4',
        'actual_cost' => 'decimal:4',
    ];

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function lease()
    {
        return $this->belongsTo(Lease::class, 'lease_id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function supplier()
    {
        return $this->belongsTo(\App\Models\Supplier::class, 'assigned_supplier_id');
    }

    public function expense()
    {
        return $this->belongsTo(\App\Models\Expense::class, 'expense_id');
    }

    public function priorityLabel(): string
    {
        return config('realestate.maintenance_priorities.' . $this->priority, $this->priority);
    }

    public function statusEnum(): MaintenanceStatus
    {
        return MaintenanceStatus::tryFrom($this->status) ?? MaintenanceStatus::Reported;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }
}

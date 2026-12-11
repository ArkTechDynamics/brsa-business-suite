<?php

namespace Modules\Fleet\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Fleet\Enums\MaintenanceStatus;
use Modules\Fleet\Enums\MaintenanceType;

class MaintenanceOrder extends Model
{
    use SoftDeletes;

    protected $table = 'fleet_maintenance_orders';

    protected $fillable = [
        'code', 'vehicle_id', 'maintenance_type', 'supplier_id', 'requested_at',
        'scheduled_at', 'started_at', 'completed_at', 'odometer', 'diagnosis',
        'parts_cost', 'labor_cost', 'other_cost', 'total_cost', 'status',
        'expense_id', 'notes', 'created_by', 'approved_by',
    ];

    protected $casts = [
        'requested_at' => 'date',
        'scheduled_at' => 'date',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'odometer' => 'float',
        'parts_cost' => 'float',
        'labor_cost' => 'float',
        'other_cost' => 'float',
        'total_cost' => 'float',
        'maintenance_type' => MaintenanceType::class,
        'status' => MaintenanceStatus::class,
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function supplier()
    {
        return $this->belongsTo(\App\Models\Supplier::class, 'supplier_id');
    }

    public function items()
    {
        return $this->hasMany(MaintenanceItem::class, 'maintenance_order_id');
    }

    public function expense()
    {
        return $this->belongsTo(\App\Models\Expense::class, 'expense_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? '—';
    }

    public function typeLabel(): string
    {
        return $this->maintenance_type?->label() ?? '—';
    }

    public function recalculateTotal(): void
    {
        $this->update([
            'total_cost' => round((float) $this->parts_cost + (float) $this->labor_cost + (float) $this->other_cost, 4),
        ]);
    }
}

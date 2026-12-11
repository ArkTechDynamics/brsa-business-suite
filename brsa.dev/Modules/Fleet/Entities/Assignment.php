<?php

namespace Modules\Fleet\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\Fleet\Enums\AssignmentStatus;

class Assignment extends Model
{
    protected $table = 'fleet_assignments';

    protected $fillable = [
        'vehicle_id', 'driver_id', 'assigned_from', 'assigned_until', 'odometer_start',
        'odometer_end', 'project_id', 'construction_site_id', 'department', 'purpose',
        'status', 'notes', 'created_by', 'closed_by',
    ];

    protected $casts = [
        'assigned_from' => 'datetime',
        'assigned_until' => 'datetime',
        'odometer_start' => 'float',
        'odometer_end' => 'float',
        'status' => AssignmentStatus::class,
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function project()
    {
        return $this->belongsTo(\Modules\Project\Entities\Project::class, 'project_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function closer()
    {
        return $this->belongsTo(\App\Models\User::class, 'closed_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', AssignmentStatus::Active->value);
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? '—';
    }

    public function distanceCovered(): ?float
    {
        if ($this->odometer_end === null) {
            return null;
        }

        return max(0.0, (float) $this->odometer_end - (float) $this->odometer_start);
    }
}

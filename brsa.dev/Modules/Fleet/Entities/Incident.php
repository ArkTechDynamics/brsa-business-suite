<?php

namespace Modules\Fleet\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\Fleet\Enums\IncidentSeverity;
use Modules\Fleet\Enums\IncidentStatus;
use Modules\Fleet\Enums\IncidentType;

class Incident extends Model
{
    protected $table = 'fleet_incidents';

    protected $fillable = [
        'vehicle_id', 'driver_id', 'incident_at', 'incident_type', 'severity', 'description',
        'location', 'police_report_no', 'insurance_claim_no', 'repair_cost', 'status',
        'closed_at', 'created_by',
    ];

    protected $casts = [
        'incident_at' => 'datetime',
        'repair_cost' => 'float',
        'closed_at' => 'datetime',
        'incident_type' => IncidentType::class,
        'severity' => IncidentSeverity::class,
        'status' => IncidentStatus::class,
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? '—';
    }

    public function typeLabel(): string
    {
        return $this->incident_type?->label() ?? '—';
    }

    public function severityLabel(): string
    {
        return $this->severity?->label() ?? '—';
    }

    public function isOpen(): bool
    {
        return $this->status !== IncidentStatus::Closed;
    }

    public function openDays(): int
    {
        return (int) $this->incident_at->copy()->startOfDay()->diffInDays(today(), false);
    }
}

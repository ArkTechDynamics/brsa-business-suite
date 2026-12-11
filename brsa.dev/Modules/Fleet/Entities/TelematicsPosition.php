<?php

namespace Modules\Fleet\Entities;

use Illuminate\Database\Eloquent\Model;

class TelematicsPosition extends Model
{
    protected $table = 'fleet_telematics_positions';

    protected $fillable = [
        'vehicle_id', 'recorded_at', 'latitude', 'longitude', 'speed_kmh',
        'odometer_km', 'ignition', 'source', 'raw_payload',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
        'speed_kmh' => 'float',
        'odometer_km' => 'float',
        'ignition' => 'boolean',
        'raw_payload' => 'array',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function isSuspicious(): bool
    {
        $threshold = (float) config('fleet.telematics.speed_threshold_kmh', 140);

        return $this->speed_kmh !== null
            && $threshold > 0
            && (float) $this->speed_kmh > $threshold;
    }

    public function sourceLabel(): string
    {
        return match ((string) $this->source) {
            'api', 'webhook' => __('Webhook télématique'),
            'csv' => __('Import CSV'),
            default => (string) $this->source ?: '—',
        };
    }

    public function coordinates(): string
    {
        return number_format((float) $this->latitude, 6, '.', '') . ', '
            . number_format((float) $this->longitude, 6, '.', '');
    }
}

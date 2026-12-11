<?php

namespace Modules\Fleet\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\Fleet\Enums\OdometerSource;

class OdometerLog extends Model
{
    protected $table = 'fleet_odometer_logs';

    protected $fillable = [
        'vehicle_id', 'reading_date', 'odometer', 'source', 'recorded_by', 'notes',
    ];

    protected $casts = [
        'reading_date' => 'date',
        'odometer' => 'float',
        'source' => OdometerSource::class,
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function recorder()
    {
        return $this->belongsTo(\App\Models\User::class, 'recorded_by');
    }

    public function sourceLabel(): string
    {
        return $this->source?->label() ?? '—';
    }
}

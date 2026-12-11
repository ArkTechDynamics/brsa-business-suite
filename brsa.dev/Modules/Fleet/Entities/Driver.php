<?php

namespace Modules\Fleet\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Fleet\Enums\DriverStatus;

class Driver extends Model
{
    use SoftDeletes;

    protected $table = 'fleet_drivers';

    protected $fillable = [
        'code', 'employee_id', 'user_id', 'name', 'phone', 'license_no',
        'license_category', 'license_expires_at', 'status', 'notes',
    ];

    protected $casts = [
        'license_expires_at' => 'date',
        'status' => DriverStatus::class,
    ];

    public function employee()
    {
        return $this->belongsTo(\App\Models\Employee::class, 'employee_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'driver_id');
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class, 'driver_id');
    }

    public function fuelLogs()
    {
        return $this->hasMany(FuelLog::class, 'driver_id');
    }

    public function incidents()
    {
        return $this->hasMany(Incident::class, 'driver_id');
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? '—';
    }

    public function isLicenseValid(): bool
    {
        return $this->license_expires_at === null || $this->license_expires_at->gte(today());
    }

    public function licenseDaysLeft(): ?int
    {
        if ($this->license_expires_at === null) {
            return null;
        }

        return (int) today()->diffInDays($this->license_expires_at->copy()->startOfDay(), false);
    }
}

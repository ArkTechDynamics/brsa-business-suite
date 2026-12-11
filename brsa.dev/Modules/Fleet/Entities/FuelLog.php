<?php

namespace Modules\Fleet\Entities;

use Illuminate\Database\Eloquent\Model;

class FuelLog extends Model
{
    protected $table = 'fleet_fuel_logs';

    protected $fillable = [
        'vehicle_id', 'driver_id', 'fueled_at', 'fuel_type', 'liters', 'unit_price',
        'total_amount', 'odometer', 'station_name', 'supplier_id', 'payment_method',
        'receipt_document_id', 'expense_id', 'is_full_tank', 'notes', 'created_by',
    ];

    protected $casts = [
        'fueled_at' => 'datetime',
        'liters' => 'float',
        'unit_price' => 'float',
        'total_amount' => 'float',
        'odometer' => 'float',
        'is_full_tank' => 'boolean',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function supplier()
    {
        return $this->belongsTo(\App\Models\Supplier::class, 'supplier_id');
    }

    public function expense()
    {
        return $this->belongsTo(\App\Models\Expense::class, 'expense_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function paymentMethodLabel(): string
    {
        return $this->payment_method
            ? (config('fleet.payment_methods.' . $this->payment_method) ?? $this->payment_method)
            : '—';
    }
}

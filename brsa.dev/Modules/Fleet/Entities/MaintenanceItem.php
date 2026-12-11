<?php

namespace Modules\Fleet\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\Fleet\Enums\MaintenanceItemType;

class MaintenanceItem extends Model
{
    protected $table = 'fleet_maintenance_items';

    protected $fillable = [
        'maintenance_order_id', 'item_type', 'description', 'quantity', 'unit_price', 'total',
    ];

    protected $casts = [
        'quantity' => 'float',
        'unit_price' => 'float',
        'total' => 'float',
        'item_type' => MaintenanceItemType::class,
    ];

    public function order()
    {
        return $this->belongsTo(MaintenanceOrder::class, 'maintenance_order_id');
    }

    public function typeLabel(): string
    {
        return $this->item_type?->label() ?? '—';
    }
}

<?php

namespace Modules\Construction\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ConstructionMetreLine extends Model
{
    protected $table = 'construction_metre_lines';

    protected $fillable = [
        'site_id', 'lot_id', 'price_schedule_item_id', 'designation', 'unit',
        'quantity', 'unit_cost', 'total_cost', 'type', 'notes', 'created_by',
    ];

    protected $casts = [
        'quantity' => 'float',
        'unit_cost' => 'float',
        'total_cost' => 'float',
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function lot()
    {
        return $this->belongsTo(ConstructionLot::class, 'lot_id');
    }

    public function priceScheduleItem()
    {
        return $this->belongsTo(ConstructionPriceScheduleItem::class, 'price_schedule_item_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return config('construction.metre_types.' . $this->type, $this->type);
    }
}

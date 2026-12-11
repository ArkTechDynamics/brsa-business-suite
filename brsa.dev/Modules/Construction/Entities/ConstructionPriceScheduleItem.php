<?php

namespace Modules\Construction\Entities;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

class ConstructionPriceScheduleItem extends Model
{
    protected $table = 'construction_price_schedule_items';

    protected $fillable = [
        'site_id', 'lot_id', 'product_id', 'item_code', 'designation', 'unit',
        'quantity', 'unit_price', 'total_price', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'quantity' => 'float',
        'unit_price' => 'float',
        'total_price' => 'float',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function lot()
    {
        return $this->belongsTo(ConstructionLot::class, 'lot_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function unitLabel(): string
    {
        return config('construction.units.' . $this->unit, $this->unit);
    }
}

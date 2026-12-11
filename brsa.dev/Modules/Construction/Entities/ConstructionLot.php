<?php

namespace Modules\Construction\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ConstructionLot extends Model
{
    protected $table = 'construction_lots';

    protected $fillable = [
        'site_id', 'code', 'name', 'description', 'budget_amount', 'weight',
        'responsible_id', 'sort_order', 'status',
    ];

    protected $casts = [
        'budget_amount' => 'float',
        'weight' => 'float',
        'sort_order' => 'integer',
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function responsible()
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    public function priceScheduleItems()
    {
        return $this->hasMany(ConstructionPriceScheduleItem::class, 'lot_id');
    }
}

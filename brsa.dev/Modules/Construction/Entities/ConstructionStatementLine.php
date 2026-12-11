<?php

namespace Modules\Construction\Entities;

use Illuminate\Database\Eloquent\Model;

class ConstructionStatementLine extends Model
{
    protected $table = 'construction_statement_lines';

    protected $fillable = [
        'statement_id', 'price_schedule_item_id', 'lot_id', 'designation', 'unit',
        'quantity_previous', 'quantity_current', 'quantity_cumulative', 'unit_price',
        'amount_previous', 'amount_current', 'amount_cumulative',
    ];

    protected $casts = [
        'quantity_previous' => 'float',
        'quantity_current' => 'float',
        'quantity_cumulative' => 'float',
        'unit_price' => 'float',
        'amount_previous' => 'float',
        'amount_current' => 'float',
        'amount_cumulative' => 'float',
    ];

    public function statement()
    {
        return $this->belongsTo(ConstructionStatement::class, 'statement_id');
    }

    public function priceScheduleItem()
    {
        return $this->belongsTo(ConstructionPriceScheduleItem::class, 'price_schedule_item_id');
    }

    public function lot()
    {
        return $this->belongsTo(ConstructionLot::class, 'lot_id');
    }
}

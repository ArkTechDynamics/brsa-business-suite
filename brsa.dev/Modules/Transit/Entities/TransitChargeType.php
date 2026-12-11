<?php

namespace Modules\Transit\Entities;

use Illuminate\Database\Eloquent\Model;

class TransitChargeType extends Model
{
    protected $table = 'transit_charge_types';

    protected $fillable = [
        'code', 'name', 'category', 'default_account_code', 'is_debours', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_debours' => 'bool',
        'is_active' => 'bool',
    ];

    public function liquidationLines()
    {
        return $this->hasMany(TransitLiquidationLine::class, 'charge_type_id');
    }
}

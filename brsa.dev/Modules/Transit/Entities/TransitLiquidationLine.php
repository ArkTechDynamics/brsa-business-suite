<?php

namespace Modules\Transit\Entities;

use Illuminate\Database\Eloquent\Model;

class TransitLiquidationLine extends Model
{
    protected $table = 'transit_liquidation_lines';

    protected $fillable = [
        'declaration_id', 'charge_type_id', 'label', 'base_amount', 'rate', 'amount', 'accounting_account_id',
    ];

    protected $casts = [
        'base_amount' => 'float',
        'rate' => 'float',
        'amount' => 'float',
    ];

    public function declaration()
    {
        return $this->belongsTo(TransitDeclaration::class, 'declaration_id');
    }

    public function chargeType()
    {
        return $this->belongsTo(TransitChargeType::class, 'charge_type_id');
    }
}

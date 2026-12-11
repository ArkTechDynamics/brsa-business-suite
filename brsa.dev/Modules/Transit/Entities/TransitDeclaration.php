<?php

namespace Modules\Transit\Entities;

use Illuminate\Database\Eloquent\Model;

class TransitDeclaration extends Model
{
    protected $table = 'transit_declarations';

    protected $fillable = [
        'dossier_id', 'declaration_no', 'customs_office', 'regime_code', 'hs_codes',
        'declared_value', 'duties', 'taxes', 'liquidation_date', 'quittance_no', 'status',
    ];

    protected $casts = [
        'liquidation_date' => 'date',
        'declared_value' => 'float',
        'duties' => 'float',
        'taxes' => 'float',
    ];

    public function dossier()
    {
        return $this->belongsTo(TransitDossier::class, 'dossier_id');
    }

    public function liquidationLines()
    {
        return $this->hasMany(TransitLiquidationLine::class, 'declaration_id');
    }
}

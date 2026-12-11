<?php

namespace Modules\Transit\Entities;

use Illuminate\Database\Eloquent\Model;

class TransitCost extends Model
{
    protected $table = 'transit_costs';

    protected $fillable = ['dossier_id', 'label', 'type', 'amount', 'is_rebilled', 'supplier_id', 'expense_id'];

    protected $casts = [
        'amount' => 'float',
        'is_rebilled' => 'bool',
    ];

    public function dossier()
    {
        return $this->belongsTo(TransitDossier::class, 'dossier_id');
    }

    public function supplier()
    {
        return $this->belongsTo(\App\Models\Supplier::class, 'supplier_id');
    }
}

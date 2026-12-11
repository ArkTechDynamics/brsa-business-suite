<?php

namespace Modules\Construction\Entities;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Model;

class ConstructionContract extends Model
{
    protected $table = 'construction_contracts';

    protected $fillable = [
        'site_id', 'contract_no', 'contract_type', 'amount', 'vat_applicable', 'signed_at',
        'client_id', 'retention_rate', 'advance_amount', 'status', 'document_id', 'notes',
    ];

    protected $casts = [
        'amount' => 'float',
        'vat_applicable' => 'boolean',
        'signed_at' => 'date',
        'retention_rate' => 'float',
        'advance_amount' => 'float',
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function client()
    {
        return $this->belongsTo(Customer::class, 'client_id');
    }

    public function contractTypeLabel(): string
    {
        return config('construction.contract_types.' . $this->contract_type, $this->contract_type);
    }
}

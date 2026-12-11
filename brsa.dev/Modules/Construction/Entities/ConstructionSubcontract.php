<?php

namespace Modules\Construction\Entities;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;
use Modules\Construction\Enums\SubcontractStatus;

class ConstructionSubcontract extends Model
{
    protected $table = 'construction_subcontracts';

    protected $fillable = [
        'site_id', 'lot_id', 'supplier_id', 'subcontract_no', 'title', 'amount',
        'retention_rate', 'advance_amount', 'start_date', 'end_date', 'status',
        'document_id', 'notes',
    ];

    protected $casts = [
        'amount' => 'float',
        'retention_rate' => 'float',
        'advance_amount' => 'float',
        'start_date' => 'date',
        'end_date' => 'date',
        'status' => SubcontractStatus::class,
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function lot()
    {
        return $this->belongsTo(ConstructionLot::class, 'lot_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function statusLabel(): string
    {
        return $this->status instanceof SubcontractStatus ? $this->status->label() : (string) $this->getRawOriginal('status');
    }
}

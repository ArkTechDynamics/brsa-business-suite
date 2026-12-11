<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\RealEstate\Enums\InspectionStatus;

class Inspection extends Model
{
    protected $table = 'realestate_inspections';

    protected $fillable = [
        'lease_id', 'unit_id', 'inspection_type', 'inspection_date', 'inspector_id',
        'meter_readings', 'condition_notes', 'deposit_deduction_amount', 'document_id', 'status',
    ];

    protected $casts = [
        'inspection_date' => 'date',
        'meter_readings' => 'array',
        'condition_notes' => 'array',
        'deposit_deduction_amount' => 'decimal:4',
    ];

    public function lease()
    {
        return $this->belongsTo(Lease::class, 'lease_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function inspector()
    {
        return $this->belongsTo(\App\Models\User::class, 'inspector_id');
    }

    public function typeLabel(): string
    {
        return config('realestate.inspection_types.' . $this->inspection_type, $this->inspection_type);
    }

    public function statusEnum(): InspectionStatus
    {
        return InspectionStatus::tryFrom($this->status) ?? InspectionStatus::Draft;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }
}

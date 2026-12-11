<?php

namespace Modules\Transit\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransitDossier extends Model
{
    use SoftDeletes;

    protected $table = 'transit_dossiers';

    protected $fillable = [
        'reference_no', 'customer_id', 'type', 'transport_mode', 'incoterm', 'regime', 'bl_number',
        'booking_no', 'carrier_name', 'vessel_name', 'voyage_no', 'container_count',
        'port_origin', 'port_destination', 'port_location', 'arrival_date',
        'goods_description', 'hs_code', 'package_count', 'gross_weight', 'volume_cbm',
        'declared_value', 'currency_id', 'exchange_rate', 'invoice_value', 'freight_value',
        'insurance_value', 'customs_value_xof', 'estimated_charges_amount',
        'duties_amount', 'taxes_amount', 'fees_amount', 'status', 'priority', 'progress',
        'assigned_to', 'project_id', 'sale_id', 'opened_at', 'expected_clearance_date',
        'cleared_at', 'delivered_at', 'closed_at', 'cancellation_reason', 'is_archived',
        'notes', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'arrival_date' => 'date',
        'opened_at' => 'date',
        'expected_clearance_date' => 'date',
        'cleared_at' => 'date',
        'delivered_at' => 'date',
        'closed_at' => 'datetime',
        'is_archived' => 'bool',
        'declared_value' => 'float',
        'exchange_rate' => 'float',
        'duties_amount' => 'float',
        'taxes_amount' => 'float',
        'fees_amount' => 'float',
        'invoice_value' => 'float',
        'freight_value' => 'float',
        'insurance_value' => 'float',
        'customs_value_xof' => 'float',
        'estimated_charges_amount' => 'float',
        'gross_weight' => 'float',
        'volume_cbm' => 'float',
    ];

    public function customer()
    {
        return $this->belongsTo(\App\Models\Customer::class, 'customer_id');
    }

    public function containers()
    {
        return $this->hasMany(TransitContainer::class, 'dossier_id');
    }

    public function declarations()
    {
        return $this->hasMany(TransitDeclaration::class, 'dossier_id');
    }

    public function documents()
    {
        return $this->hasMany(TransitDocument::class, 'dossier_id');
    }

    public function costs()
    {
        return $this->hasMany(TransitCost::class, 'dossier_id');
    }

    public function parties()
    {
        return $this->hasMany(TransitParty::class, 'dossier_id');
    }

    public function activities()
    {
        return $this->hasMany(TransitActivity::class, 'dossier_id')->latest('id');
    }

    public function project()
    {
        return $this->belongsTo(\Modules\Project\Entities\Project::class, 'project_id');
    }

    public function sale()
    {
        return $this->belongsTo(\App\Models\Sale::class, 'sale_id');
    }

    public function assignee()
    {
        return $this->belongsTo(\App\Models\User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function totalCosts(): float
    {
        return (float) $this->costs()->sum('amount');
    }

    public function statusLabel(): string
    {
        return config('transit.dossier_statuses.' . $this->status, $this->status);
    }

    public function daysOpen(): ?int
    {
        $start = $this->opened_at ?: $this->created_at;
        if (!$start || in_array($this->status, ['closed', 'cancelled'], true)) {
            return null;
        }

        return (int) $start->diffInDays(now());
    }
}

<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\RealEstate\Enums\SaleDealStatus;

class SaleDeal extends Model
{
    protected $table = 'realestate_sale_deals';

    protected $fillable = [
        'code', 'property_id', 'unit_id', 'buyer_customer_id', 'mandate_id', 'deal_price',
        'commission_amount', 'status', 'quotation_id', 'sale_id', 'completed_at', 'notes', 'created_by',
    ];

    protected $casts = [
        'deal_price' => 'decimal:4',
        'commission_amount' => 'decimal:4',
        'completed_at' => 'datetime',
    ];

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\Customer::class, 'buyer_customer_id');
    }

    public function mandate()
    {
        return $this->belongsTo(Mandate::class, 'mandate_id');
    }

    public function quotation()
    {
        return $this->belongsTo(\App\Models\Quotation::class, 'quotation_id');
    }

    public function sale()
    {
        return $this->belongsTo(\App\Models\Sale::class, 'sale_id');
    }

    public function statusEnum(): SaleDealStatus
    {
        return SaleDealStatus::tryFrom($this->status) ?? SaleDealStatus::Prospect;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }
}

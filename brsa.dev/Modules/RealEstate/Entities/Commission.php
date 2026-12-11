<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\RealEstate\Enums\CommissionStatus;

class Commission extends Model
{
    protected $table = 'realestate_commissions';

    protected $fillable = [
        'mandate_id', 'source_type', 'source_id', 'commission_type', 'base_amount', 'rate',
        'amount', 'tax_amount', 'total_amount', 'invoice_id', 'status', 'earned_at',
    ];

    protected $casts = [
        'earned_at' => 'date',
        'base_amount' => 'decimal:4',
        'rate' => 'decimal:4',
        'amount' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'total_amount' => 'decimal:4',
    ];

    public function mandate()
    {
        return $this->belongsTo(Mandate::class, 'mandate_id');
    }

    public function sourceLabel(): string
    {
        return match ($this->source_type) {
            'lease' => 'Bail',
            'sale_deal' => 'Vente',
            default => $this->source_type,
        };
    }

    public function statusEnum(): CommissionStatus
    {
        return CommissionStatus::tryFrom($this->status) ?? CommissionStatus::Pending;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }
}

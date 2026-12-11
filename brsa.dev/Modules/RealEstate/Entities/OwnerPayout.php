<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\RealEstate\Enums\PayoutStatus;

class OwnerPayout extends Model
{
    protected $table = 'realestate_owner_payouts';

    protected $fillable = [
        'code', 'owner_id', 'statement_id', 'payout_date', 'amount', 'payment_method',
        'bank_reference', 'status', 'accounting_status', 'notes', 'created_by',
    ];

    protected $casts = [
        'payout_date' => 'date',
        'amount' => 'decimal:4',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function statement()
    {
        return $this->belongsTo(OwnerStatement::class, 'statement_id');
    }

    public function statusEnum(): PayoutStatus
    {
        return PayoutStatus::tryFrom($this->status) ?? PayoutStatus::Pending;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    public function methodLabel(): string
    {
        return config('realestate.payment_methods.' . $this->payment_method, $this->payment_method);
    }
}

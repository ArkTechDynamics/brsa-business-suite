<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\RealEstate\Enums\OwnerStatementStatus;

class OwnerStatement extends Model
{
    protected $table = 'realestate_owner_statements';

    protected $fillable = [
        'code', 'owner_id', 'period_start', 'period_end', 'gross_rent', 'management_fees',
        'other_charges', 'tax_withheld', 'net_payable', 'status', 'approved_at', 'paid_at', 'created_by',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
        'gross_rent' => 'decimal:4',
        'management_fees' => 'decimal:4',
        'other_charges' => 'decimal:4',
        'tax_withheld' => 'decimal:4',
        'net_payable' => 'decimal:4',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function lines()
    {
        return $this->hasMany(OwnerStatementLine::class, 'statement_id');
    }

    public function payouts()
    {
        return $this->hasMany(OwnerPayout::class, 'statement_id');
    }

    public function statusEnum(): OwnerStatementStatus
    {
        return OwnerStatementStatus::tryFrom($this->status) ?? OwnerStatementStatus::Draft;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }
}

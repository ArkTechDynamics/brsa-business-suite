<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;

class OwnerStatementLine extends Model
{
    protected $table = 'realestate_owner_statement_lines';

    protected $fillable = [
        'statement_id', 'line_type', 'reference_type', 'reference_id', 'label',
        'debit', 'credit', 'amount',
    ];

    protected $casts = [
        'debit' => 'decimal:4',
        'credit' => 'decimal:4',
        'amount' => 'decimal:4',
    ];

    public function statement()
    {
        return $this->belongsTo(OwnerStatement::class, 'statement_id');
    }

    public function typeLabel(): string
    {
        return match ($this->line_type) {
            'rent' => 'Loyer encaissé',
            'charge' => 'Charge',
            'commission' => 'Honoraires de gérance',
            'repair' => 'Travaux',
            'tax' => 'Retenue fiscale',
            'payout_adjustment' => 'Ajustement reversement',
            default => $this->line_type,
        };
    }
}

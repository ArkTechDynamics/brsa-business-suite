<?php

namespace App\Tenancy\Models;

class Payment extends CentralModel
{
    protected $table = 'payments';

    protected $fillable = [
        'invoice_id', 'tenant_id', 'method', 'amount', 'reference', 'paid_at', 'recorded_by',
    ];

    protected $casts = [
        'amount' => 'float',
        'paid_at' => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}

<?php

namespace App\Tenancy\Models;

class InvoiceItem extends CentralModel
{
    protected $table = 'invoice_items';

    protected $fillable = ['invoice_id', 'label', 'quantity', 'unit_price', 'total'];

    protected $casts = [
        'quantity' => 'float',
        'unit_price' => 'float',
        'total' => 'float',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}

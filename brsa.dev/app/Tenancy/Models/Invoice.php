<?php

namespace App\Tenancy\Models;

class Invoice extends CentralModel
{
    protected $table = 'invoices';

    protected $fillable = [
        'tenant_id', 'subscription_id', 'number', 'status', 'subtotal',
        'tax', 'total', 'currency', 'due_at', 'paid_at',
    ];

    protected $casts = [
        'subtotal' => 'float',
        'tax' => 'float',
        'total' => 'float',
        'due_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'invoice_id');
    }
}

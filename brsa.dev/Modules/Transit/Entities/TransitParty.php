<?php

namespace Modules\Transit\Entities;

use Illuminate\Database\Eloquent\Model;

class TransitParty extends Model
{
    protected $table = 'transit_parties';

    protected $fillable = [
        'dossier_id', 'party_role', 'customer_id', 'supplier_id', 'name',
        'address', 'city', 'phone', 'email', 'tax_id',
    ];

    public function dossier()
    {
        return $this->belongsTo(TransitDossier::class, 'dossier_id');
    }

    public function customer()
    {
        return $this->belongsTo(\App\Models\Customer::class, 'customer_id');
    }

    public function supplier()
    {
        return $this->belongsTo(\App\Models\Supplier::class, 'supplier_id');
    }

    public function roleLabel(): string
    {
        return [
            'shipper' => 'Expéditeur',
            'consignee' => 'Destinataire',
            'notify_party' => 'Partie à notifier',
            'agent' => 'Agent',
            'carrier' => 'Transporteur maritime',
            'customs_broker' => 'Courtier en douane',
            'bank' => 'Banque',
            'insurance' => 'Assurance',
            'transporter' => 'Transporteur terrestre',
            'other' => 'Autre',
        ][$this->party_role] ?? $this->party_role;
    }
}

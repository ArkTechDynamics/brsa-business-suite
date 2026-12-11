<?php

namespace Modules\Construction\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\Construction\Enums\AcceptanceStatus;
use Modules\Construction\Enums\AcceptanceType;

class ConstructionAcceptance extends Model
{
    protected $table = 'construction_acceptances';

    protected $fillable = [
        'site_id', 'acceptance_type', 'acceptance_date', 'report_document_id',
        'retention_release_amount', 'status', 'signed_by_client_at', 'notes',
    ];

    protected $casts = [
        'acceptance_date' => 'date',
        'retention_release_amount' => 'float',
        'acceptance_type' => AcceptanceType::class,
        'status' => AcceptanceStatus::class,
        'signed_by_client_at' => 'datetime',
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function typeLabel(): string
    {
        return $this->acceptance_type instanceof AcceptanceType ? $this->acceptance_type->label() : (string) $this->getRawOriginal('acceptance_type');
    }

    public function statusLabel(): string
    {
        return $this->status instanceof AcceptanceStatus ? $this->status->label() : (string) $this->getRawOriginal('status');
    }
}

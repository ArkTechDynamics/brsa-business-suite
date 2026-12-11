<?php

namespace Modules\Construction\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Modules\Construction\Enums\VariationOrderStatus;

class ConstructionVariationOrder extends Model
{
    protected $table = 'construction_variation_orders';

    protected $fillable = [
        'site_id', 'code', 'title', 'description', 'amount_delta', 'time_extension_days',
        'status', 'approved_at', 'approved_by', 'document_id',
    ];

    protected $casts = [
        'amount_delta' => 'float',
        'time_extension_days' => 'integer',
        'status' => VariationOrderStatus::class,
        'approved_at' => 'datetime',
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function statusLabel(): string
    {
        return $this->status instanceof VariationOrderStatus ? $this->status->label() : (string) $this->getRawOriginal('status');
    }
}

<?php

namespace Modules\Construction\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Modules\Construction\Enums\ReserveSeverity;
use Modules\Construction\Enums\ReserveStatus;

class ConstructionReserve extends Model
{
    protected $table = 'construction_reserves';

    protected $fillable = [
        'site_id', 'statement_id', 'description', 'severity', 'status',
        'raised_at', 'lifted_at', 'lifted_by',
    ];

    protected $casts = [
        'severity' => ReserveSeverity::class,
        'status' => ReserveStatus::class,
        'raised_at' => 'datetime',
        'lifted_at' => 'datetime',
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function statement()
    {
        return $this->belongsTo(ConstructionStatement::class, 'statement_id');
    }

    public function lifter()
    {
        return $this->belongsTo(User::class, 'lifted_by');
    }

    public function severityLabel(): string
    {
        return $this->severity instanceof ReserveSeverity ? $this->severity->label() : (string) $this->getRawOriginal('severity');
    }

    public function statusLabel(): string
    {
        return $this->status instanceof ReserveStatus ? $this->status->label() : (string) $this->getRawOriginal('status');
    }
}

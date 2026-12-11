<?php

namespace Modules\Construction\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\Construction\Enums\PhaseStatus;

class ConstructionPhase extends Model
{
    protected $table = 'construction_phases';

    protected $fillable = [
        'site_id', 'lot_id', 'name', 'planned_start', 'planned_end', 'actual_start', 'actual_end',
        'progress_percent', 'weight', 'status', 'sort_order',
    ];

    protected $casts = [
        'planned_start' => 'date',
        'planned_end' => 'date',
        'actual_start' => 'date',
        'actual_end' => 'date',
        'progress_percent' => 'float',
        'weight' => 'float',
        'status' => PhaseStatus::class,
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function lot()
    {
        return $this->belongsTo(ConstructionLot::class, 'lot_id');
    }

    public function statusLabel(): string
    {
        return $this->status instanceof PhaseStatus ? $this->status->label() : (string) $this->getRawOriginal('status');
    }

    public function isDelayed(): bool
    {
        return $this->planned_end !== null
            && $this->progress_percent < 100
            && $this->planned_end->isPast();
    }
}

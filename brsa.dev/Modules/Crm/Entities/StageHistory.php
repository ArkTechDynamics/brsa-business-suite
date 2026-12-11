<?php

namespace Modules\Crm\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class StageHistory extends Model
{
    protected $table = 'crm_stage_histories';

    public $timestamps = false;

    protected $fillable = [
        'opportunity_id', 'from_stage_id', 'to_stage_id', 'changed_by', 'changed_at',
        'duration_seconds', 'notes',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
        'duration_seconds' => 'integer',
    ];

    public function opportunity()
    {
        return $this->belongsTo(Opportunity::class, 'opportunity_id');
    }

    public function fromStage()
    {
        return $this->belongsTo(Stage::class, 'from_stage_id');
    }

    public function toStage()
    {
        return $this->belongsTo(Stage::class, 'to_stage_id');
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function durationForHumans(): string
    {
        if ($this->duration_seconds === null) {
            return '—';
        }
        $seconds = (int) $this->duration_seconds;
        if ($seconds < 3600) {
            return max(1, (int) round($seconds / 60)) . ' min';
        }
        if ($seconds < 86400) {
            return round($seconds / 3600, 1) . ' h';
        }

        return round($seconds / 86400, 1) . ' j';
    }
}

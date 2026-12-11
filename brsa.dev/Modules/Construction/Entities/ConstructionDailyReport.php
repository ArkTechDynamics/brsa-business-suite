<?php

namespace Modules\Construction\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Modules\Construction\Enums\DailyReportStatus;

class ConstructionDailyReport extends Model
{
    protected $table = 'construction_daily_reports';

    protected $fillable = [
        'site_id', 'report_date', 'weather', 'workforce_count', 'work_done', 'incidents',
        'equipment_notes', 'submitted_by', 'validated_by', 'status',
    ];

    protected $casts = [
        'report_date' => 'date',
        'workforce_count' => 'integer',
        'status' => DailyReportStatus::class,
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function statusLabel(): string
    {
        return $this->status instanceof DailyReportStatus ? $this->status->label() : (string) $this->getRawOriginal('status');
    }

    public function weatherLabel(): string
    {
        return $this->weather ? config('construction.weather_conditions.' . $this->weather, $this->weather) : '—';
    }
}

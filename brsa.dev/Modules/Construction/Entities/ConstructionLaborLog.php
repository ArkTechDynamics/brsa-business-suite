<?php

namespace Modules\Construction\Entities;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ConstructionLaborLog extends Model
{
    protected $table = 'construction_labor_logs';

    protected $fillable = [
        'site_id', 'log_date', 'employee_id', 'worker_name', 'hours', 'hourly_rate',
        'total_cost', 'task_description', 'created_by',
    ];

    protected $casts = [
        'log_date' => 'date',
        'hours' => 'float',
        'hourly_rate' => 'float',
        'total_cost' => 'float',
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function workerLabel(): string
    {
        return $this->worker_name ?: ($this->employee?->name ?: '—');
    }

    public function recalculate(): void
    {
        $this->total_cost = round((float) $this->hours * (float) $this->hourly_rate, 4);
        $this->save();
    }
}

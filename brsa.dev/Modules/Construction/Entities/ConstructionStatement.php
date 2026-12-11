<?php

namespace Modules\Construction\Entities;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Construction\Enums\StatementStatus;

class ConstructionStatement extends Model
{
    use SoftDeletes;

    protected $table = 'construction_statements';

    protected $fillable = [
        'code', 'site_id', 'statement_no', 'period_start', 'period_end', 'statement_date',
        'previous_cumulative_amount', 'current_amount', 'cumulative_amount', 'retention_amount',
        'advance_deduction', 'other_deductions', 'vat_rate', 'vat_amount', 'total_due', 'status',
        'submitted_at', 'approved_at', 'certified_at', 'invoiced_at', 'certified_by', 'sale_id',
        'rejection_reason', 'notes', 'created_by',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'statement_date' => 'date',
        'previous_cumulative_amount' => 'float',
        'current_amount' => 'float',
        'cumulative_amount' => 'float',
        'retention_amount' => 'float',
        'advance_deduction' => 'float',
        'other_deductions' => 'float',
        'vat_rate' => 'float',
        'vat_amount' => 'float',
        'total_due' => 'float',
        'status' => StatementStatus::class,
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'certified_at' => 'datetime',
        'invoiced_at' => 'datetime',
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function lines()
    {
        return $this->hasMany(ConstructionStatementLine::class, 'statement_id');
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function certifiedBy()
    {
        return $this->belongsTo(User::class, 'certified_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reserves()
    {
        return $this->hasMany(ConstructionReserve::class, 'statement_id');
    }

    public function statusLabel(): string
    {
        return $this->status instanceof StatementStatus ? $this->status->label() : (string) $this->getRawOriginal('status');
    }

    public function isLocked(): bool
    {
        $status = $this->status instanceof StatementStatus ? $this->status : StatementStatus::from((string) $this->getRawOriginal('status'));

        return $status->isLocked();
    }
}

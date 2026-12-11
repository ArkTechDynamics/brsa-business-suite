<?php

namespace Modules\Construction\Entities;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Construction\Enums\SiteStatus;
use Modules\Project\Entities\Project;

class ConstructionSite extends Model
{
    use SoftDeletes;

    protected $table = 'construction_sites';

    protected $fillable = [
        'project_id', 'code', 'name', 'customer_id', 'site_type', 'address', 'city', 'country_id',
        'start_date', 'planned_end_date', 'actual_end_date', 'contract_amount', 'budget_amount',
        'retention_rate', 'advance_rate', 'manager_id', 'engineer_name', 'architect_name',
        'status', 'notes', 'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'planned_end_date' => 'date',
        'actual_end_date' => 'date',
        'contract_amount' => 'float',
        'budget_amount' => 'float',
        'retention_rate' => 'float',
        'advance_rate' => 'float',
        'status' => SiteStatus::class,
    ];

    // -----------------------------------------------------------------
    // Relations socle
    // -----------------------------------------------------------------
    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // -----------------------------------------------------------------
    // Relations module
    // -----------------------------------------------------------------
    public function contract()
    {
        return $this->hasOne(ConstructionContract::class, 'site_id');
    }

    public function lots()
    {
        return $this->hasMany(ConstructionLot::class, 'site_id')->orderBy('sort_order');
    }

    public function priceScheduleItems()
    {
        return $this->hasMany(ConstructionPriceScheduleItem::class, 'site_id')->orderBy('sort_order');
    }

    public function metreLines()
    {
        return $this->hasMany(ConstructionMetreLine::class, 'site_id')->latest('id');
    }

    public function phases()
    {
        return $this->hasMany(ConstructionPhase::class, 'site_id')->orderBy('sort_order');
    }

    public function subcontracts()
    {
        return $this->hasMany(ConstructionSubcontract::class, 'site_id')->latest('id');
    }

    public function dailyReports()
    {
        return $this->hasMany(ConstructionDailyReport::class, 'site_id')->latest('report_date');
    }

    public function statements()
    {
        return $this->hasMany(ConstructionStatement::class, 'site_id')->orderBy('statement_no');
    }

    public function costs()
    {
        return $this->hasMany(ConstructionSiteCost::class, 'site_id')->latest('cost_date');
    }

    public function equipmentAssignments()
    {
        return $this->hasMany(ConstructionEquipmentAssignment::class, 'site_id')->latest('id');
    }

    public function laborLogs()
    {
        return $this->hasMany(ConstructionLaborLog::class, 'site_id')->latest('log_date');
    }

    public function reserves()
    {
        return $this->hasMany(ConstructionReserve::class, 'site_id')->latest('id');
    }

    public function acceptances()
    {
        return $this->hasMany(ConstructionAcceptance::class, 'site_id')->latest('acceptance_date');
    }

    public function variationOrders()
    {
        return $this->hasMany(ConstructionVariationOrder::class, 'site_id')->latest('id');
    }

    // -----------------------------------------------------------------
    // Helpers métier
    // -----------------------------------------------------------------
    public function statusLabel(): string
    {
        return $this->status instanceof SiteStatus ? $this->status->label() : (string) $this->getRawOriginal('status');
    }

    public function approvedVariationsTotal(): float
    {
        return (float) $this->variationOrders()
            ->whereIn('status', ['approved', 'applied'])
            ->sum('amount_delta');
    }

    public function contractCeiling(): float
    {
        return (float) $this->contract_amount + $this->approvedVariationsTotal();
    }

    public function certifiedWorksTotal(): float
    {
        return (float) $this->statements()
            ->whereIn('status', ['certified', 'invoiced', 'paid'])
            ->sum('current_amount');
    }

    public function retentionTotal(): float
    {
        return (float) $this->statements()
            ->whereIn('status', ['certified', 'invoiced', 'paid'])
            ->sum('retention_amount');
    }

    public function hasBlockingReserves(): bool
    {
        return $this->reserves()
            ->where('severity', 'blocking')
            ->whereIn('status', ['open', 'in_progress'])
            ->exists();
    }
}

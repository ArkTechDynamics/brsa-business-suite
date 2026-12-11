<?php

namespace Modules\Crm\Entities;

use App\Models\Customer;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Crm\Entities\Concerns\VisibleToOwner;
use Modules\Crm\Enums\OpportunityStatus;

class Opportunity extends Model
{
    use SoftDeletes;
    use VisibleToOwner;

    protected $table = 'crm_opportunities';

    protected $fillable = [
        'code', 'name', 'pipeline_id', 'stage_id', 'lead_id', 'customer_id', 'owner_id',
        'amount', 'currency_id', 'exchange_rate', 'amount_xof', 'probability',
        'expected_close_date', 'status', 'won_at', 'lost_at', 'lost_reason_id', 'source_id',
        'quotation_id', 'sale_id', 'description', 'next_activity_at', 'stage_changed_at',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'amount' => 'decimal:4',
        'exchange_rate' => 'decimal:8',
        'amount_xof' => 'decimal:4',
        'probability' => 'integer',
        'expected_close_date' => 'date',
        'won_at' => 'datetime',
        'lost_at' => 'datetime',
        'next_activity_at' => 'datetime',
        'stage_changed_at' => 'datetime',
    ];

    public function pipeline()
    {
        return $this->belongsTo(Pipeline::class, 'pipeline_id');
    }

    public function stage()
    {
        return $this->belongsTo(Stage::class, 'stage_id');
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function source()
    {
        return $this->belongsTo(Source::class, 'source_id');
    }

    public function lostReason()
    {
        return $this->belongsTo(LostReason::class, 'lost_reason_id');
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function contacts()
    {
        return $this->morphMany(Contact::class, 'contactable');
    }

    public function activities()
    {
        return $this->morphMany(Activity::class, 'activityable')->latest('due_at');
    }

    public function stageHistories()
    {
        return $this->hasMany(StageHistory::class, 'opportunity_id')->latest('changed_at');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusEnum(): ?OpportunityStatus
    {
        return OpportunityStatus::tryFrom($this->status);
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()?->label() ?? $this->status;
    }

    public function statusColor(): string
    {
        return $this->statusEnum()?->color() ?? 'secondary';
    }

    public function weightedAmount(): float
    {
        return round((float) $this->amount_xof * ((int) $this->probability) / 100, 4);
    }

    public function isOpen(): bool
    {
        return $this->status === OpportunityStatus::Open->value;
    }
}

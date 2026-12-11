<?php

namespace Modules\Crm\Entities;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Crm\Entities\Concerns\VisibleToOwner;
use Modules\Crm\Enums\LeadStatus;

class Lead extends Model
{
    use SoftDeletes;
    use VisibleToOwner;

    protected $table = 'crm_leads';

    protected $fillable = [
        'code', 'name', 'company_name', 'contact_name', 'email', 'phone', 'whatsapp',
        'source_id', 'owner_id', 'status', 'score', 'customer_id', 'notes',
        'next_activity_at', 'last_contacted_at', 'converted_at', 'converted_by',
        'created_by', 'updated_by',
    ];

    protected $casts = [
        'next_activity_at' => 'datetime',
        'last_contacted_at' => 'datetime',
        'converted_at' => 'datetime',
        'score' => 'integer',
    ];

    public function source()
    {
        return $this->belongsTo(Source::class, 'source_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function contacts()
    {
        return $this->morphMany(Contact::class, 'contactable');
    }

    public function activities()
    {
        return $this->morphMany(Activity::class, 'activityable')->latest('due_at');
    }

    public function opportunities()
    {
        return $this->hasMany(Opportunity::class, 'lead_id');
    }

    public function convertedBy()
    {
        return $this->belongsTo(User::class, 'converted_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusEnum(): ?LeadStatus
    {
        return LeadStatus::tryFrom($this->status);
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()?->label() ?? $this->status;
    }

    public function statusColor(): string
    {
        return $this->statusEnum()?->color() ?? 'secondary';
    }

    public function isConverted(): bool
    {
        return $this->status === LeadStatus::Converted->value;
    }
}

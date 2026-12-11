<?php

namespace Modules\Crm\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Crm\Enums\ActivityStatus;
use Modules\Crm\Enums\ActivityType;
use Modules\Crm\Support\CrmAccess;

class Activity extends Model
{
    protected $table = 'crm_activities';

    protected $fillable = [
        'activity_type', 'subject', 'description', 'activityable_type', 'activityable_id',
        'due_at', 'remind_at', 'completed_at', 'status', 'outcome', 'duration_minutes',
        'user_id', 'created_by',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'remind_at' => 'datetime',
        'completed_at' => 'datetime',
        'duration_minutes' => 'integer',
    ];

    public function activityable()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }
        if (CrmAccess::seesAll($user)) {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($user) {
            $sub->where('user_id', $user->id)->orWhere('created_by', $user->id);
        });
    }

    public function isVisibleTo(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return CrmAccess::seesAll($user)
            || (int) $this->user_id === (int) $user->id
            || (int) $this->created_by === (int) $user->id;
    }

    public function typeEnum(): ?ActivityType
    {
        return ActivityType::tryFrom($this->activity_type);
    }

    public function statusEnum(): ?ActivityStatus
    {
        return ActivityStatus::tryFrom($this->status);
    }

    public function typeLabel(): string
    {
        return $this->typeEnum()?->label() ?? $this->activity_type;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()?->label() ?? $this->status;
    }

    public function statusColor(): string
    {
        return $this->statusEnum()?->color() ?? 'secondary';
    }

    public function isOverdue(): bool
    {
        return $this->status === ActivityStatus::Planned->value && $this->due_at && $this->due_at->isPast();
    }
}

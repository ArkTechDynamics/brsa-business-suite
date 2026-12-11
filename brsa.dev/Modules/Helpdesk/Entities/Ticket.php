<?php

namespace Modules\Helpdesk\Entities;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Helpdesk\Enums\TicketPriority;
use Modules\Helpdesk\Enums\TicketSource;
use Modules\Helpdesk\Enums\TicketStatus;
use Modules\Project\Entities\Project;

class Ticket extends Model
{
    use SoftDeletes;

    protected $table = 'helpdesk_tickets';

    protected $fillable = [
        'code', 'subject', 'description', 'category_id', 'priority', 'status',
        'requester_type', 'requester_id', 'customer_id', 'contact_name', 'contact_email', 'contact_phone',
        'source', 'assigned_to', 'sla_policy_id', 'first_response_due_at', 'resolution_due_at',
        'first_responded_at', 'resolved_at', 'closed_at', 'last_reply_at', 'reopened_at',
        'sla_paused_at', 'sla_paused_minutes', 'project_id', 'sale_id',
        'satisfaction_rating', 'satisfaction_comment', 'tags', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'first_response_due_at' => 'datetime',
        'resolution_due_at' => 'datetime',
        'first_responded_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        'last_reply_at' => 'datetime',
        'reopened_at' => 'datetime',
        'sla_paused_at' => 'datetime',
        'sla_paused_minutes' => 'integer',
        'satisfaction_rating' => 'integer',
    ];

    // -----------------------------------------------------------------
    // Relations
    // -----------------------------------------------------------------

    public function category()
    {
        return $this->belongsTo(TicketCategory::class, 'category_id');
    }

    public function slaPolicy()
    {
        return $this->belongsTo(SlaPolicy::class, 'sla_policy_id');
    }

    public function replies()
    {
        return $this->hasMany(TicketReply::class, 'ticket_id')->oldest('id');
    }

    public function publicReplies()
    {
        return $this->hasMany(TicketReply::class, 'ticket_id')
            ->where('is_internal_note', false)
            ->oldest('id');
    }

    public function activities()
    {
        return $this->hasMany(TicketActivity::class, 'ticket_id')->latest('id');
    }

    public function attachments()
    {
        return $this->hasMany(TicketAttachment::class, 'ticket_id')->latest('id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function requester()
    {
        return $this->morphTo(__FUNCTION__, 'requester_type', 'requester_id');
    }

    // -----------------------------------------------------------------
    // Scopes
    // -----------------------------------------------------------------

    public function scopeOpen($query)
    {
        return $query->whereNotIn('status', [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value]);
    }

    public function scopeOverdueFirstResponse($query)
    {
        return $query->whereNotIn('status', [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value])
            ->whereNotNull('first_response_due_at')
            ->whereNull('first_responded_at')
            ->where('first_response_due_at', '<', now());
    }

    public function scopeOverdueResolution($query)
    {
        return $query->whereNotIn('status', [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value])
            ->whereNotNull('resolution_due_at')
            ->whereNull('resolved_at')
            ->where('resolution_due_at', '<', now());
    }

    public function scopeSlaAtRisk($query, int $hours = 24)
    {
        return $query->whereNotIn('status', [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value])
            ->whereNotNull('resolution_due_at')
            ->whereNull('resolved_at')
            ->where('resolution_due_at', '<=', now()->addHours($hours));
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    public function statusEnum(): TicketStatus
    {
        return TicketStatus::tryFrom((string) $this->status) ?? TicketStatus::NEW;
    }

    public function priorityEnum(): TicketPriority
    {
        return TicketPriority::tryFrom((string) $this->priority) ?? TicketPriority::MEDIUM;
    }

    public function sourceEnum(): TicketSource
    {
        return TicketSource::tryFrom((string) $this->source) ?? TicketSource::INTERNAL;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    public function priorityLabel(): string
    {
        return $this->priorityEnum()->label();
    }

    public function requesterName(): string
    {
        if ($this->customer) {
            return $this->customer->company_name ?: $this->customer->name;
        }
        if ($this->contact_name) {
            return $this->contact_name;
        }
        if ($this->requester_type === User::class && $this->requester_id) {
            return User::whereKey($this->requester_id)->value('name') ?: __('Utilisateur');
        }

        return $this->contact_email ?: __('Demandeur inconnu');
    }

    public function isFirstResponseBreached(): bool
    {
        return $this->first_response_due_at !== null
            && $this->first_responded_at === null
            && now()->greaterThan($this->first_response_due_at);
    }

    public function isResolutionBreached(): bool
    {
        return $this->resolution_due_at !== null
            && $this->resolved_at === null
            && now()->greaterThan($this->resolution_due_at);
    }

    /**
     * Avancement de l'horloge SLA en pourcentage (0-100).
     */
    public function slaProgress(string $field = 'resolution'): ?int
    {
        $due = $field === 'first_response' ? $this->first_response_due_at : $this->resolution_due_at;
        $done = $field === 'first_response' ? $this->first_responded_at : $this->resolved_at;

        if (!$due || !$this->created_at) {
            return null;
        }

        $total = abs($this->created_at->diffInMinutes($due));
        if ($total <= 0) {
            return 100;
        }

        $reference = $done ?: now();
        $elapsed = abs($this->created_at->diffInMinutes($reference)) - (int) $this->sla_paused_minutes;

        return (int) max(0, min(100, round($elapsed / $total * 100)));
    }

    public function slaBadgeColor(string $field = 'resolution'): string
    {
        $percent = $this->slaProgress($field) ?? 0;
        if ($percent >= 100) {
            return 'danger';
        }
        if ($percent >= (int) config('helpdesk.sla.alert_percent', 80)) {
            return 'warning';
        }

        return 'success';
    }
}

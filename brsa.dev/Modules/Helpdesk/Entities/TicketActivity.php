<?php

namespace Modules\Helpdesk\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TicketActivity extends Model
{
    protected $table = 'helpdesk_ticket_activities';

    public $timestamps = false;

    protected $fillable = [
        'ticket_id', 'actor_type', 'actor_id', 'action', 'old_value', 'new_value', 'metadata', 'created_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function ticket()
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    public function actorName(): string
    {
        if ($this->actor_type === 'user' && $this->actor_id) {
            return User::whereKey($this->actor_id)->value('name') ?: __('Agent');
        }

        return __('Système');
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'created' => __('Ticket créé'),
            'assigned' => __('Assignation'),
            'status_changed' => __('Changement de statut'),
            'priority_changed' => __('Changement de priorité'),
            'replied' => __('Réponse envoyée'),
            'note_added' => __('Note interne ajoutée'),
            'sla_breached' => __('Dépassement SLA'),
            'sla_recalculated' => __('SLA recalculé'),
            'resolved' => __('Ticket résolu'),
            'closed' => __('Ticket clôturé'),
            'reopened' => __('Ticket réouvert'),
            'attachment_added' => __('Pièce jointe ajoutée'),
            'deleted' => __('Ticket supprimé'),
            default => $this->action,
        };
    }
}

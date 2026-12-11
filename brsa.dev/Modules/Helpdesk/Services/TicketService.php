<?php

namespace Modules\Helpdesk\Services;

use App\Models\User;
use App\Support\UploadName;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\Helpdesk\Entities\SlaPolicy;
use Modules\Helpdesk\Entities\Ticket;
use Modules\Helpdesk\Entities\TicketActivity;
use Modules\Helpdesk\Entities\TicketAttachment;
use Modules\Helpdesk\Entities\TicketCategory;
use Modules\Helpdesk\Entities\TicketReply;
use Modules\Helpdesk\Enums\TicketStatus;

class TicketService
{
    public function __construct(private readonly SlaService $sla)
    {
    }

    // -----------------------------------------------------------------
    // Création
    // -----------------------------------------------------------------

    public function create(array $data, User $actor): Ticket
    {
        return DB::transaction(function () use ($data, $actor) {
            $category = !empty($data['category_id']) ? TicketCategory::find($data['category_id']) : null;
            $policy = !empty($data['sla_policy_id'])
                ? SlaPolicy::find($data['sla_policy_id'])
                : $this->sla->policyFor($category);

            $ticket = new Ticket($data);
            $ticket->code = !empty($data['code']) ? $data['code'] : $this->nextCode();
            $ticket->status = $data['status'] ?? TicketStatus::NEW->value;
            $ticket->priority = $data['priority'] ?? 'medium';
            $ticket->source = $data['source'] ?? 'internal';
            $ticket->sla_policy_id = $policy?->id;
            $ticket->created_by = $actor->id;
            $ticket->updated_by = $actor->id;

            [$firstDue, $resolutionDue] = $this->sla->dueDates($policy, now());
            $ticket->first_response_due_at = $firstDue;
            $ticket->resolution_due_at = $resolutionDue;

            $ticket->save();

            $this->log($ticket, 'created', null, $ticket->status, [
                'priority' => $ticket->priority,
                'sla_policy_id' => $ticket->sla_policy_id,
            ], $actor);

            return $ticket;
        });
    }

    /**
     * Utilise la séquence partagée si elle est disponible, sinon une
     * numérotation locale HD-AAAA-000001.
     */
    public function nextCode(): string
    {
        $sequenceClass = '\\App\\Services\\BrsaSequenceService';
        if (class_exists($sequenceClass) && Schema::hasTable('brsa_sequences')) {
            try {
                return app($sequenceClass)->next('ticket');
            } catch (\Throwable) {
                // Repli local ci-dessous.
            }
        }

        $prefix = 'HD-' . now()->format('Y') . '-';
        $last = Ticket::withTrashed()
            ->where('code', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('code');
        $sequence = 1;
        if ($last && preg_match('/(\d+)$/', $last, $matches)) {
            $sequence = (int) $matches[1] + 1;
        }

        return $prefix . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }

    // -----------------------------------------------------------------
    // Réponses et notes
    // -----------------------------------------------------------------

    /**
     * @param array<int, UploadedFile> $files
     */
    public function reply(Ticket $ticket, array $data, User $actor, bool $internal = false, array $files = []): TicketReply
    {
        if ($ticket->status === TicketStatus::CLOSED->value) {
            throw ValidationException::withMessages([
                'body' => __('Ce ticket est clôturé : réouvrez-le avant de répondre.'),
            ]);
        }

        return DB::transaction(function () use ($ticket, $data, $actor, $internal, $files) {
            $reply = $ticket->replies()->create([
                'author_type' => 'user',
                'author_id' => $actor->id,
                'body' => $data['body'],
                'is_internal_note' => $internal,
            ]);

            $ticket->last_reply_at = now();

            if (!$internal && !$ticket->first_responded_at) {
                $ticket->first_responded_at = now();

                if ($ticket->first_response_due_at
                    && now()->greaterThan($ticket->first_response_due_at)
                    && !$this->hasBreachLog($ticket, 'first_response')) {
                    $this->log($ticket, 'sla_breached', null, 'first_response', [
                        'due_at' => $ticket->first_response_due_at->toDateTimeString(),
                        'responded_at' => now()->toDateTimeString(),
                    ], $actor);
                }
            }

            if (!$internal && $ticket->status === TicketStatus::NEW->value) {
                $ticket->status = TicketStatus::OPEN->value;
                $this->log($ticket, 'status_changed', TicketStatus::NEW->value, TicketStatus::OPEN->value, null, $actor);
            }

            $ticket->updated_by = $actor->id;
            $ticket->save();

            foreach ($files as $file) {
                $this->attach($ticket, $file, $reply->id, $actor);
            }

            $this->log($ticket, $internal ? 'note_added' : 'replied', null, null, [
                'reply_id' => $reply->id,
                'attachments' => count($files),
            ], $actor);

            return $reply;
        });
    }

    // -----------------------------------------------------------------
    // Assignation et statuts
    // -----------------------------------------------------------------

    public function assign(Ticket $ticket, ?int $assigneeId, User $actor): void
    {
        DB::transaction(function () use ($ticket, $assigneeId, $actor) {
            $old = $ticket->assigned_to;
            if ((int) $old === (int) $assigneeId) {
                return;
            }

            $ticket->assigned_to = $assigneeId;

            if ($assigneeId && $ticket->status === TicketStatus::NEW->value) {
                $ticket->status = TicketStatus::OPEN->value;
                $this->log($ticket, 'status_changed', TicketStatus::NEW->value, TicketStatus::OPEN->value, null, $actor);
            }

            $ticket->updated_by = $actor->id;
            $ticket->save();

            $this->log(
                $ticket,
                'assigned',
                $old ? (string) $old : null,
                $assigneeId ? (string) $assigneeId : null,
                null,
                $actor
            );
        });
    }

    public function changeStatus(Ticket $ticket, string $status, ?User $actor = null): void
    {
        $to = TicketStatus::tryFrom($status);
        if (!$to) {
            throw ValidationException::withMessages(['status' => __('Statut inconnu.')]);
        }

        $from = $ticket->statusEnum();
        if ($from === $to) {
            return;
        }
        if (!$from->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => __('Transition de « :from » vers « :to » non autorisée.', [
                    'from' => $from->label(),
                    'to' => $to->label(),
                ]),
            ]);
        }

        DB::transaction(fn () => $this->applyStatus($ticket, $to, $actor));
    }

    public function resolve(Ticket $ticket, User $actor): void
    {
        $isAssignedAgent = $ticket->assigned_to && (int) $ticket->assigned_to === (int) $actor->id;
        $isSupervisor = $actor->can('helpdesk-ticket-assign');

        if (!$isAssignedAgent && !$isSupervisor) {
            throw ValidationException::withMessages([
                'status' => __('Seul l’agent assigné ou un superviseur peut résoudre ce ticket.'),
            ]);
        }

        $this->changeStatus($ticket, TicketStatus::RESOLVED->value, $actor);
    }

    public function close(Ticket $ticket, ?User $actor = null): void
    {
        $this->changeStatus($ticket, TicketStatus::CLOSED->value, $actor);
    }

    public function reopen(Ticket $ticket, User $actor): void
    {
        $reference = $ticket->closed_at ?: $ticket->resolved_at;
        $reopenDays = (int) config('helpdesk.sla.reopen_days', 7);
        $isSupervisor = $actor->can('helpdesk-ticket-assign');

        if ($reference && !$isSupervisor && $reference->lt(now()->subDays($reopenDays))) {
            throw ValidationException::withMessages([
                'status' => __('Le délai de réouverture de :days jours est dépassé : créez un nouveau ticket en référençant :code.', [
                    'days' => $reopenDays,
                    'code' => $ticket->code,
                ]),
            ]);
        }

        $this->changeStatus($ticket, TicketStatus::REOPENED->value, $actor);
    }

    private function applyStatus(Ticket $ticket, TicketStatus $to, ?User $actor): void
    {
        $from = $ticket->statusEnum();
        $ticket->status = $to->value;

        if ($to === TicketStatus::RESOLVED) {
            $ticket->resolved_at = $ticket->resolved_at ?: now();
        } elseif ($to === TicketStatus::CLOSED) {
            $ticket->closed_at = now();
            $ticket->resolved_at = $ticket->resolved_at ?: now();
        } elseif ($to === TicketStatus::REOPENED) {
            $ticket->reopened_at = now();
            $ticket->resolved_at = null;
            $ticket->closed_at = null;
        }

        $pauseStatuses = (array) config('helpdesk.sla.pause_statuses', []);
        $wasPaused = in_array($from->value, $pauseStatuses, true);
        $isPaused = in_array($to->value, $pauseStatuses, true);

        if (!$wasPaused && $isPaused) {
            $ticket->sla_paused_at = now();
        } elseif ($wasPaused && !$isPaused && $ticket->sla_paused_at) {
            $pausedMinutes = max(0, (int) floor((now()->getTimestamp() - $ticket->sla_paused_at->getTimestamp()) / 60));
            $ticket->sla_paused_minutes = (int) $ticket->sla_paused_minutes + $pausedMinutes;
            if ($ticket->first_response_due_at) {
                $ticket->first_response_due_at = $ticket->first_response_due_at->copy()->addMinutes($pausedMinutes);
            }
            if ($ticket->resolution_due_at) {
                $ticket->resolution_due_at = $ticket->resolution_due_at->copy()->addMinutes($pausedMinutes);
            }
            $ticket->sla_paused_at = null;
        }

        if ($actor) {
            $ticket->updated_by = $actor->id;
        }
        $ticket->save();

        $this->log($ticket, 'status_changed', $from->value, $to->value, null, $actor);

        if ($to === TicketStatus::RESOLVED) {
            $this->log($ticket, 'resolved', null, null, null, $actor);

            if ($ticket->resolution_due_at
                && now()->greaterThan($ticket->resolution_due_at)
                && !$this->hasBreachLog($ticket, 'resolution')) {
                $this->log($ticket, 'sla_breached', null, 'resolution', [
                    'due_at' => $ticket->resolution_due_at->toDateTimeString(),
                    'resolved_at' => ($ticket->resolved_at ?? now())->toDateTimeString(),
                ], $actor);
            }
        } elseif ($to === TicketStatus::CLOSED) {
            $this->log($ticket, 'closed', null, null, null, $actor);
        } elseif ($to === TicketStatus::REOPENED) {
            $this->log($ticket, 'reopened', null, null, null, $actor);
        }
    }

    // -----------------------------------------------------------------
    // Mise à jour
    // -----------------------------------------------------------------

    public function update(Ticket $ticket, array $data, User $actor): Ticket
    {
        return DB::transaction(function () use ($ticket, $data, $actor) {
            $oldPriority = $ticket->priority;
            $oldCategory = $ticket->category_id;

            $ticket->fill($data);
            $ticket->updated_by = $actor->id;
            $ticket->save();

            if (array_key_exists('priority', $data) && $oldPriority !== $ticket->priority) {
                $this->log($ticket, 'priority_changed', $oldPriority, $ticket->priority, null, $actor);
                if (config('helpdesk.sla.recalculate_on_priority_change', true)) {
                    $this->recalculateSla($ticket, $actor);
                }
            }

            if (array_key_exists('category_id', $data) && (int) $oldCategory !== (int) $ticket->category_id) {
                $this->recalculateSla($ticket, $actor);
            }

            return $ticket;
        });
    }

    /**
     * R-HD-06 : l'ancien calcul est conservé dans le journal d'activité.
     */
    public function recalculateSla(Ticket $ticket, ?User $actor = null): void
    {
        if (in_array($ticket->status, [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value], true)) {
            return;
        }

        $policy = $this->sla->policyFor($ticket->category);
        $old = [
            'sla_policy_id' => $ticket->sla_policy_id,
            'first_response_due_at' => $ticket->first_response_due_at?->toDateTimeString(),
            'resolution_due_at' => $ticket->resolution_due_at?->toDateTimeString(),
        ];

        [$firstDue, $resolutionDue] = $this->sla->dueDates($policy, $ticket->created_at ?: now());

        $ticket->sla_policy_id = $policy?->id;
        if (!$ticket->first_responded_at) {
            $ticket->first_response_due_at = $firstDue;
        }
        $ticket->resolution_due_at = $resolutionDue;
        $ticket->save();

        $this->log(
            $ticket,
            'sla_recalculated',
            $old['resolution_due_at'],
            $ticket->resolution_due_at?->toDateTimeString(),
            $old,
            $actor
        );
    }

    // -----------------------------------------------------------------
    // Pièces jointes
    // -----------------------------------------------------------------

    public function attach(Ticket $ticket, UploadedFile $file, ?int $replyId, User $actor): TicketAttachment
    {
        $directory = trim((string) config('helpdesk.attachments.directory', 'uploads/helpdesk'), '/') . '/' . $ticket->id;
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $name = UploadName::stamp() . '.' . $extension;

        // Lire les métadonnées avant le déplacement du fichier temporaire.
        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getClientMimeType();
        $size = (int) $file->getSize();

        $target = public_path($directory);
        if (!is_dir($target)) {
            mkdir($target, 0755, true);
        }
        $file->move($target, $name);

        $attachment = $ticket->attachments()->create([
            'ticket_reply_id' => $replyId,
            'file_name' => $originalName,
            'file_path' => $directory . '/' . $name,
            'mime_type' => $mimeType,
            'file_size' => $size,
            'uploaded_by' => $actor->id,
        ]);

        $this->log($ticket, 'attachment_added', null, $attachment->file_name, [
            'attachment_id' => $attachment->id,
        ], $actor);

        return $attachment;
    }

    public function deleteAttachment(TicketAttachment $attachment): void
    {
        $path = public_path($attachment->file_path);
        if (is_file($path)) {
            @unlink($path);
        }

        $attachment->delete();
    }

    // -----------------------------------------------------------------
    // Suppression logique
    // -----------------------------------------------------------------

    public function delete(Ticket $ticket, ?User $actor = null): void
    {
        DB::transaction(function () use ($ticket, $actor) {
            $this->log($ticket, 'deleted', null, null, null, $actor);
            $ticket->delete();
        });
    }

    // -----------------------------------------------------------------
    // Journal
    // -----------------------------------------------------------------

    public function log(
        Ticket $ticket,
        string $action,
        ?string $oldValue = null,
        ?string $newValue = null,
        ?array $metadata = null,
        ?User $actor = null
    ): TicketActivity {
        return $ticket->activities()->create([
            'actor_type' => $actor ? 'user' : 'system',
            'actor_id' => $actor?->id,
            'action' => $action,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }

    private function hasBreachLog(Ticket $ticket, string $field): bool
    {
        return $ticket->activities()
            ->where('action', 'sla_breached')
            ->where('new_value', $field)
            ->exists();
    }
}

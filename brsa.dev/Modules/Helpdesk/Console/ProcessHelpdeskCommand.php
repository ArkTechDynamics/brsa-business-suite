<?php

namespace Modules\Helpdesk\Console;

use Illuminate\Console\Command;
use Modules\Helpdesk\Entities\Ticket;
use Modules\Helpdesk\Enums\TicketStatus;
use Modules\Helpdesk\Services\TicketService;

class ProcessHelpdeskCommand extends Command
{
    protected $signature = 'helpdesk:process {--dry-run : Affiche les actions sans les exécuter}';

    protected $description = 'Clôture les tickets résolus expirés et historise les dépassements SLA';

    public function handle(TicketService $tickets): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $autoCloseHours = (int) config('helpdesk.sla.auto_close_hours', 72);

        $toClose = Ticket::where('status', TicketStatus::RESOLVED->value)
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<=', now()->subHours($autoCloseHours))
            ->where(function ($query) {
                $query->whereNull('last_reply_at')
                    ->orWhereColumn('last_reply_at', '<=', 'resolved_at');
            })
            ->get();

        $this->info(sprintf('%d ticket(s) résolu(s) à clôturer.', $toClose->count()));

        $closed = 0;
        foreach ($toClose as $ticket) {
            if ($dryRun) {
                $this->line('  [dry-run] clôture ' . $ticket->code);
                continue;
            }

            try {
                $tickets->changeStatus($ticket, TicketStatus::CLOSED->value);
                $closed++;
            } catch (\Throwable $exception) {
                $this->warn('  ' . $ticket->code . ' : ' . $exception->getMessage());
            }
        }

        $breached = 0;
        $candidates = Ticket::whereNotIn('status', [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value])
            ->where(function ($query) {
                $query->where(function ($sub) {
                    $sub->whereNotNull('first_response_due_at')
                        ->whereNull('first_responded_at')
                        ->where('first_response_due_at', '<', now());
                })->orWhere(function ($sub) {
                    $sub->whereNotNull('resolution_due_at')
                        ->whereNull('resolved_at')
                        ->where('resolution_due_at', '<', now());
                });
            })
            ->get();

        foreach ($candidates as $ticket) {
            if ($ticket->first_response_due_at && !$ticket->first_responded_at && $ticket->first_response_due_at->isPast()) {
                $already = $ticket->activities()
                    ->where('action', 'sla_breached')
                    ->where('new_value', 'first_response')
                    ->exists();

                if (!$already) {
                    if ($dryRun) {
                        $this->line('  [dry-run] SLA 1re réponse dépassé ' . $ticket->code);
                    } else {
                        $tickets->log($ticket, 'sla_breached', null, 'first_response', [
                            'due_at' => $ticket->first_response_due_at->toDateTimeString(),
                        ]);
                        $breached++;
                    }
                }
            }

            if ($ticket->resolution_due_at && !$ticket->resolved_at && $ticket->resolution_due_at->isPast()) {
                $already = $ticket->activities()
                    ->where('action', 'sla_breached')
                    ->where('new_value', 'resolution')
                    ->exists();

                if (!$already) {
                    if ($dryRun) {
                        $this->line('  [dry-run] SLA résolution dépassé ' . $ticket->code);
                    } else {
                        $tickets->log($ticket, 'sla_breached', null, 'resolution', [
                            'due_at' => $ticket->resolution_due_at->toDateTimeString(),
                        ]);
                        $breached++;
                    }
                }
            }
        }

        $this->info(sprintf('%d dépassement(s) SLA historisé(s), %d ticket(s) clôturé(s).', $breached, $closed));

        return self::SUCCESS;
    }
}

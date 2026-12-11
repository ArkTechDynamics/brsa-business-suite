<?php

namespace Modules\Portal\Services;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Support côté client : lecture, création et réponse aux tickets Helpdesk.
 * Toutes les requêtes sont filtrées sur customer_id.
 */
class PortalTicketService
{
    public function available(): bool
    {
        return class_exists('\\Modules\\Helpdesk\\Entities\\Ticket')
            && Schema::hasTable('helpdesk_tickets');
    }

    public function paginate(Customer $customer, int $perPage = 10): LengthAwarePaginator
    {
        $class = '\\Modules\\Helpdesk\\Entities\\Ticket';

        return $class::query()
            ->where('customer_id', $customer->id)
            ->with(['category'])
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(Customer $customer, int $ticketId): mixed
    {
        $class = '\\Modules\\Helpdesk\\Entities\\Ticket';

        return $class::query()
            ->where('customer_id', $customer->id)
            ->with(['category', 'replies' => fn ($query) => $query->where('is_internal_note', false)])
            ->findOrFail($ticketId);
    }

    public function openCount(Customer $customer): int
    {
        if (! $this->available()) {
            return 0;
        }
        $class = '\\Modules\\Helpdesk\\Entities\\Ticket';

        return (int) $class::query()
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['resolved', 'closed'])
            ->count();
    }

    public function categories(): Collection
    {
        $class = '\\Modules\\Helpdesk\\Entities\\TicketCategory';
        if (! class_exists($class) || ! Schema::hasTable('helpdesk_ticket_categories')) {
            return collect();
        }

        return $class::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
    }

    public function create(Customer $customer, User $user, array $data): mixed
    {
        $this->assertAvailable();
        $this->assertOpenLimit($customer);

        $payload = [
            'subject' => $data['subject'],
            'description' => $data['description'],
            'category_id' => $data['category_id'] ?? null,
            'priority' => $data['priority'] ?? 'medium',
            'source' => 'portal',
            'customer_id' => $customer->id,
            'requester_type' => Customer::class,
            'requester_id' => $customer->id,
            'contact_name' => $customer->name,
            'contact_email' => $customer->email,
            'contact_phone' => $customer->phone_number,
        ];

        $serviceClass = '\\Modules\\Helpdesk\\Services\\TicketService';
        if (class_exists($serviceClass)) {
            return app($serviceClass)->create($payload, $user);
        }

        return $this->createFallback($payload, $user);
    }

    public function reply(Customer $customer, mixed $ticket, string $body): mixed
    {
        $this->assertAvailable();

        if ((int) $ticket->customer_id !== (int) $customer->id) {
            abort(404);
        }
        if ($ticket->status === 'closed') {
            throw ValidationException::withMessages([
                'body' => __('Ce ticket est clôturé : créez un nouveau ticket pour continuer.'),
            ]);
        }

        return DB::transaction(function () use ($customer, $ticket, $body) {
            $reply = $ticket->replies()->create([
                'author_type' => 'customer',
                'author_id' => $customer->id,
                'body' => $body,
                'is_internal_note' => false,
            ]);

            $oldStatus = (string) $ticket->status;
            if ($ticket->status === 'new') {
                $ticket->status = 'open';
            } elseif ($ticket->status === 'resolved') {
                $ticket->status = 'reopened';
                $ticket->reopened_at = now();
                $ticket->resolved_at = null;
            }

            $ticket->last_reply_at = now();
            $ticket->save();

            if (class_exists('\\Modules\\Helpdesk\\Entities\\TicketActivity')
                && Schema::hasTable('helpdesk_ticket_activities')) {
                $ticket->activities()->create([
                    'actor_type' => 'customer',
                    'actor_id' => $customer->id,
                    'action' => 'replied',
                    'old_value' => $oldStatus,
                    'new_value' => (string) $ticket->status,
                    'metadata' => ['reply_id' => $reply->id, 'from' => 'portal'],
                    'created_at' => now(),
                ]);
            }

            return $reply;
        });
    }

    private function assertAvailable(): void
    {
        if (! $this->available()) {
            throw ValidationException::withMessages([
                'subject' => __('Le module support n’est pas disponible pour le moment.'),
            ]);
        }
    }

    private function assertOpenLimit(Customer $customer): void
    {
        $max = (int) config('portal.tickets.max_open', 10);
        if ($max > 0 && $this->openCount($customer) >= $max) {
            throw ValidationException::withMessages([
                'subject' => __('Vous avez atteint le nombre maximal de tickets ouverts (:max).', ['max' => $max]),
            ]);
        }
    }

    private function createFallback(array $payload, User $user): mixed
    {
        $class = '\\Modules\\Helpdesk\\Entities\\Ticket';
        $ticket = new $class($payload);
        $ticket->code = $this->nextCode();
        $ticket->status = 'new';
        $ticket->created_by = $user->id;
        $ticket->updated_by = $user->id;
        $ticket->save();

        return $ticket;
    }

    private function nextCode(): string
    {
        $class = '\\Modules\\Helpdesk\\Entities\\Ticket';
        $prefix = 'HD-' . now()->format('Y') . '-';
        $last = $class::query()->where('code', 'like', $prefix . '%')->orderByDesc('id')->value('code');
        $sequence = $last && preg_match('/(\d+)$/', (string) $last, $matches) ? ((int) $matches[1] + 1) : 1;

        return $prefix . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }
}

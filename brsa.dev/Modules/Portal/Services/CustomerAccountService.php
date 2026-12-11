<?php

namespace Modules\Portal\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CustomerAccountService
{
    public function salesQuery(Customer $customer)
    {
        return Sale::query()
            ->where('customer_id', $customer->id)
            ->whereNull('voided_at');
    }

    public function sales(Customer $customer, int $perPage = 15): LengthAwarePaginator
    {
        return $this->salesQuery($customer)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function payments(Customer $customer, int $perPage = 15): LengthAwarePaginator
    {
        return Payment::query()
            ->whereHas('sale', fn ($query) => $query->where('customer_id', $customer->id))
            ->with('sale')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function saleDue(Sale $sale): float
    {
        return max(0.0, round((float) $sale->grand_total - (float) ($sale->paid_amount ?? 0), 2));
    }

    public function invoicedTotal(Customer $customer): float
    {
        return round((float) $this->salesQuery($customer)->sum('grand_total'), 2);
    }

    public function paidTotal(Customer $customer): float
    {
        return round((float) $this->salesQuery($customer)->sum('paid_amount'), 2);
    }

    public function balance(Customer $customer): float
    {
        return round(
            $this->invoicedTotal($customer)
            - $this->paidTotal($customer)
            + (float) ($customer->opening_balance ?? 0),
            2
        );
    }

    public function payableBalance(Customer $customer): float
    {
        return max(0.0, $this->balance($customer));
    }

    public function summary(Customer $customer): array
    {
        $sales = $this->salesQuery($customer);
        $nextDue = (clone $sales)
            ->whereRaw('grand_total > COALESCE(paid_amount, 0)')
            ->whereNotNull('due_date')
            ->orderBy('due_date')
            ->first();

        return [
            'invoiced' => round((float) (clone $sales)->sum('grand_total'), 2),
            'paid' => round((float) (clone $sales)->sum('paid_amount'), 2),
            'opening_balance' => round((float) ($customer->opening_balance ?? 0), 2),
            'deposit' => round((float) ($customer->deposit ?? 0), 2),
            'balance' => $this->balance($customer),
            'payable' => $this->payableBalance($customer),
            'open_dossiers' => $this->openTransitDossierCount($customer),
            'open_tickets' => $this->openTicketCount($customer),
            'next_due' => $nextDue,
            'next_due_amount' => $nextDue ? $this->saleDue($nextDue) : 0.0,
        ];
    }

    public function openTransitDossiers(Customer $customer, int $limit = 5): Collection
    {
        $class = '\\Modules\\Transit\\Entities\\TransitDossier';
        if (! class_exists($class) || ! Schema::hasTable('transit_dossiers')) {
            return collect();
        }

        return $class::query()
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['closed', 'cancelled'])
            ->where('is_archived', false)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function openTransitDossierCount(Customer $customer): int
    {
        $class = '\\Modules\\Transit\\Entities\\TransitDossier';
        if (! class_exists($class) || ! Schema::hasTable('transit_dossiers')) {
            return 0;
        }

        return (int) $class::query()
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['closed', 'cancelled'])
            ->where('is_archived', false)
            ->count();
    }

    public function upcomingDueSales(Customer $customer, int $limit = 5): Collection
    {
        return $this->salesQuery($customer)
            ->whereRaw('grand_total > COALESCE(paid_amount, 0)')
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->limit($limit)
            ->get();
    }

    public function openTickets(Customer $customer, int $limit = 5): Collection
    {
        $class = '\\Modules\\Helpdesk\\Entities\\Ticket';
        if (! class_exists($class) || ! Schema::hasTable('helpdesk_tickets')) {
            return collect();
        }

        return $class::query()
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['resolved', 'closed'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function openTicketCount(Customer $customer): int
    {
        $class = '\\Modules\\Helpdesk\\Entities\\Ticket';
        if (! class_exists($class) || ! Schema::hasTable('helpdesk_tickets')) {
            return 0;
        }

        return (int) $class::query()
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['resolved', 'closed'])
            ->count();
    }
}

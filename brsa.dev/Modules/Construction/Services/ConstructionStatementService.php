<?php

namespace Modules\Construction\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Construction\Entities\ConstructionPriceScheduleItem;
use Modules\Construction\Entities\ConstructionSite;
use Modules\Construction\Entities\ConstructionStatement;
use Modules\Construction\Entities\ConstructionStatementLine;
use Modules\Construction\Enums\StatementStatus;

class ConstructionStatementService
{
    public function __construct(private ConstructionSequenceService $sequences)
    {
    }

    /**
     * Crée une situation en brouillon à partir des quantités saisies par BPU.
     *
     * @param  array<int, float|string>  $items  [price_schedule_item_id => quantité de la période]
     */
    public function create(ConstructionSite $site, array $data, array $items): ConstructionStatement
    {
        return DB::transaction(function () use ($site, $data, $items) {
            $previous = $site->statements()
                ->whereIn('status', ['certified', 'invoiced', 'paid'])
                ->orderByDesc('statement_no')
                ->first();

            $statement = $site->statements()->create([
                'code' => $this->sequences->nextStatementCode(),
                'statement_no' => ((int) $site->statements()->max('statement_no')) + 1,
                'period_start' => $data['period_start'],
                'period_end' => $data['period_end'],
                'statement_date' => $data['statement_date'] ?? now()->toDateString(),
                'previous_cumulative_amount' => $previous?->cumulative_amount ?? 0,
                'current_amount' => 0,
                'cumulative_amount' => (float) ($previous?->cumulative_amount ?? 0),
                'retention_amount' => 0,
                'advance_deduction' => 0,
                'other_deductions' => $data['other_deductions'] ?? 0,
                'vat_rate' => $data['vat_rate'] ?? config('construction.vat_rate_default', 18),
                'vat_amount' => 0,
                'total_due' => 0,
                'status' => StatementStatus::Draft->value,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $this->syncLines($statement, $items);

            return $this->recalculate($statement);
        });
    }

    public function update(ConstructionStatement $statement, array $data, ?array $items = null): ConstructionStatement
    {
        $this->assertStatus($statement, [StatementStatus::Draft]);

        return DB::transaction(function () use ($statement, $data, $items) {
            $statement->update([
                'period_start' => $data['period_start'],
                'period_end' => $data['period_end'],
                'statement_date' => $data['statement_date'] ?? $statement->statement_date,
                'other_deductions' => $data['other_deductions'] ?? $statement->other_deductions,
                'vat_rate' => $data['vat_rate'] ?? $statement->vat_rate,
                'notes' => $data['notes'] ?? $statement->notes,
            ]);

            if ($items !== null) {
                $this->syncLines($statement, $items);
            }

            return $this->recalculate($statement);
        });
    }

    /**
     * Reconstruit les lignes de la situation à partir des quantités courantes.
     *
     * @param  array<int, float|string>  $items
     */
    public function syncLines(ConstructionStatement $statement, array $items): void
    {
        $statement->lines()->delete();

        foreach ($items as $itemId => $quantityCurrent) {
            $quantityCurrent = round((float) $quantityCurrent, 3);
            if ($quantityCurrent <= 0) {
                continue;
            }

            $item = ConstructionPriceScheduleItem::where('site_id', $statement->site_id)->findOrFail($itemId);
            $quantityPrevious = $this->previousQuantity($statement, $item->id);
            $quantityCumulative = $quantityPrevious + $quantityCurrent;
            $unitPrice = (float) $item->unit_price;

            $statement->lines()->create([
                'price_schedule_item_id' => $item->id,
                'lot_id' => $item->lot_id,
                'designation' => $item->designation,
                'unit' => $item->unit,
                'quantity_previous' => $quantityPrevious,
                'quantity_current' => $quantityCurrent,
                'quantity_cumulative' => $quantityCumulative,
                'unit_price' => $unitPrice,
                'amount_previous' => round($quantityPrevious * $unitPrice, 4),
                'amount_current' => round($quantityCurrent * $unitPrice, 4),
                'amount_cumulative' => round($quantityCumulative * $unitPrice, 4),
            ]);
        }
    }

    /**
     * Quantité cumulée déjà certifiée pour un poste BPU (situations antérieures).
     */
    public function previousQuantity(ConstructionStatement $statement, int $itemId): float
    {
        return (float) (ConstructionStatementLine::query()
            ->where('price_schedule_item_id', $itemId)
            ->whereHas('statement', function ($query) use ($statement) {
                $query->where('site_id', $statement->site_id)
                    ->whereIn('status', ['certified', 'invoiced', 'paid'])
                    ->where('statement_no', '<', $statement->statement_no);
            })
            ->orderByDesc('id')
            ->value('quantity_cumulative') ?? 0);
    }

    /**
     * Recalcule retenue de garantie, récupération d'avance, TVA et net à payer.
     */
    public function recalculate(ConstructionStatement $statement): ConstructionStatement
    {
        return DB::transaction(function () use ($statement) {
            $statement->refresh()->load('lines', 'site');

            $current = round((float) $statement->lines->sum('amount_current'), 4);
            $previous = (float) $statement->previous_cumulative_amount;
            $cumulative = $previous + $current;

            $site = $statement->site;
            $retention = round($current * ((float) $site->retention_rate) / 100, 4);

            $advanceRate = (float) $site->advance_rate;
            $advanceCeiling = (float) $site->contract_amount * $advanceRate / 100;
            $alreadyDeducted = (float) $site->statements()
                ->where('id', '<>', $statement->id)
                ->whereIn('status', ['certified', 'invoiced', 'paid'])
                ->sum('advance_deduction');
            $advance = min(
                round($current * $advanceRate / 100, 4),
                max(0, round($advanceCeiling - $alreadyDeducted, 4))
            );

            $other = (float) $statement->other_deductions;
            $vatRate = (float) $statement->vat_rate;
            // La TVA porte sur les travaux HT diminués des autres déductions ;
            // la retenue de garantie et l'avance sont des retenues de paiement.
            $vatBase = max(0, $current - $other);
            $vat = round($vatBase * $vatRate / 100, 4);
            $totalDue = round($current - $retention - $advance - $other + $vat, 4);

            $statement->update([
                'current_amount' => $current,
                'cumulative_amount' => $cumulative,
                'retention_amount' => $retention,
                'advance_deduction' => $advance,
                'vat_amount' => $vat,
                'total_due' => $totalDue,
            ]);

            return $statement;
        });
    }

    public function submit(ConstructionStatement $statement): ConstructionStatement
    {
        $this->assertStatus($statement, [StatementStatus::Draft]);

        if (! $statement->lines()->exists()) {
            throw ValidationException::withMessages([
                'items' => __('La situation ne contient aucune ligne de travaux.'),
            ]);
        }

        $this->recalculate($statement);
        $this->assertWithinCeiling($statement);

        $statement->update([
            'status' => StatementStatus::Submitted->value,
            'submitted_at' => now(),
        ]);

        return $statement;
    }

    public function approve(ConstructionStatement $statement): ConstructionStatement
    {
        $this->assertStatus($statement, [StatementStatus::Submitted]);

        $statement->update([
            'status' => StatementStatus::Approved->value,
            'approved_at' => now(),
        ]);

        return $statement;
    }

    public function certify(ConstructionStatement $statement): ConstructionStatement
    {
        $this->assertStatus($statement, [StatementStatus::Approved]);

        $this->recalculate($statement);
        $this->assertWithinCeiling($statement);

        $statement->update([
            'status' => StatementStatus::Certified->value,
            'certified_at' => now(),
            'certified_by' => auth()->id(),
        ]);

        app(\Modules\Construction\Services\Accounting\ConstructionAccountingService::class)
            ->postStatementCertified($statement->fresh());

        return $statement;
    }

    /**
     * Rattache la situation certifiée à une vente SalePro existante.
     * La création de la vente reste du ressort du moteur de ventes SalePro.
     */
    public function invoice(ConstructionStatement $statement, int $saleId): ConstructionStatement
    {
        $this->assertStatus($statement, [StatementStatus::Certified]);

        $sale = \App\Models\Sale::findOrFail($saleId);
        if ($statement->site->customer_id && (int) $sale->customer_id !== (int) $statement->site->customer_id) {
            throw ValidationException::withMessages([
                'sale_id' => __('La vente sélectionnée n\'appartient pas au client du chantier.'),
            ]);
        }

        $statement->update([
            'status' => StatementStatus::Invoiced->value,
            'invoiced_at' => now(),
            'sale_id' => $sale->id,
        ]);

        return $statement;
    }

    public function reject(ConstructionStatement $statement, string $reason): ConstructionStatement
    {
        $this->assertStatus($statement, [StatementStatus::Submitted, StatementStatus::Approved]);

        if (blank($reason)) {
            throw ValidationException::withMessages([
                'rejection_reason' => __('Le motif de rejet est obligatoire.'),
            ]);
        }

        $statement->update([
            'status' => StatementStatus::Rejected->value,
            'rejection_reason' => $reason,
        ]);

        return $statement;
    }

    public function cancel(ConstructionStatement $statement): ConstructionStatement
    {
        $this->assertStatus($statement, [StatementStatus::Draft, StatementStatus::Rejected]);

        $statement->update(['status' => StatementStatus::Cancelled->value]);

        return $statement;
    }

    /**
     * R-BTP-03 : une situation ne peut excéder contrat + avenants approuvés.
     */
    public function assertWithinCeiling(ConstructionStatement $statement): void
    {
        $ceiling = $statement->site->contractCeiling();
        if ($ceiling <= 0) {
            return;
        }

        $tolerance = (float) config('construction.contract_tolerance_percent', 0);
        $max = $ceiling * (1 + $tolerance / 100);

        if ((float) $statement->cumulative_amount > $max + 0.0001) {
            throw ValidationException::withMessages([
                'items' => __('Le cumul de la situation (:cumul) dépasse le plafond contractuel (:plafond).', [
                    'cumul' => number_format((float) $statement->cumulative_amount, 2, ',', ' '),
                    'plafond' => number_format($max, 2, ',', ' '),
                ]),
            ]);
        }
    }

    /**
     * Postes BPU disponibles à la saisie d'une situation, avec quantités déjà certifiées.
     *
     * @return array<int, array{item: ConstructionPriceScheduleItem, previous: float, remaining: float}>
     */
    public function lineableItems(ConstructionStatement $statement): array
    {
        return $statement->site->priceScheduleItems()
            ->where('is_active', true)
            ->with('lot')
            ->get()
            ->map(function (ConstructionPriceScheduleItem $item) use ($statement) {
                $previous = $this->previousQuantity($statement, $item->id);

                return [
                    'item' => $item,
                    'previous' => $previous,
                    'remaining' => max(0, (float) $item->quantity - $previous),
                ];
            })
            ->all();
    }

    /**
     * @param  array<int, StatementStatus>  $allowed
     */
    private function assertStatus(ConstructionStatement $statement, array $allowed): void
    {
        $status = $statement->status instanceof StatementStatus
            ? $statement->status
            : StatementStatus::from((string) $statement->getRawOriginal('status'));

        if (! in_array($status, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => __('Action impossible : la situation est au statut « :status ».', [
                    'status' => $status->label(),
                ]),
            ]);
        }
    }
}

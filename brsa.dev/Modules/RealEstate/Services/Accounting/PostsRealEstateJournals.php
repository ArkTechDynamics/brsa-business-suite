<?php

namespace Modules\RealEstate\Services\Accounting;

use App\Models\AccountingSyncQueue;
use App\Models\JournalEntry;
use App\Services\AccountingModeService;
use App\Services\AccountingResult;
use App\Services\AccountingService;
use App\Services\JournalBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Points d'entrÃ©e comptables communs aux piÃ¨ces du module Immobilier.
 *
 * Toute Ã©criture passe par JournalBuilder (jamais d'INSERT direct dans
 * journal_entries), est idempotente par famille d'Ã©vÃ©nement et met Ã  jour le
 * statut comptable de la piÃ¨ce source ainsi que accounting_sync_queue.
 */
trait PostsRealEstateJournals
{
    /**
     * @param  callable(string, JournalBuilder): JournalBuilder  $build
     */
    protected function postJournal(
        Model $source,
        string $eventFamily,
        string $referencePrefix,
        callable $build,
        ?string $entryDate = null,
        ?string $note = null,
        ?string $sourceSubtype = null
    ): AccountingResult {
        if (!app(AccountingModeService::class)->isDoubleEntryAuthoritative()) {
            return AccountingResult::skippedLegacyMode();
        }

        $sourceType = get_class($source);
        $sourceId = (int) $source->getKey();

        try {
            return DB::transaction(function () use ($source, $sourceType, $sourceId, $eventFamily, $referencePrefix, $build, $entryDate, $note, $sourceSubtype) {
                $existing = $this->activeJournalInFamily($sourceType, $sourceId, $eventFamily);
                if ($existing) {
                    $this->markAccountingStatus($source, 'posted', $existing);
                    $this->syncAccountingQueue($sourceType, $sourceId, 'posted');

                    return AccountingResult::success($existing);
                }

                $eventType = $this->nextEventInFamily($sourceType, $sourceId, $eventFamily);

                $builder = JournalBuilder::create()
                    ->setSource($sourceType, $sourceId)
                    ->setEventType($eventType)
                    ->setReference($referencePrefix . '-' . $sourceId . '-' . strtoupper($eventType))
                    ->setDate($entryDate ?: now()->toDateString())
                    ->setGlobalWarehouseScope();

                if ($sourceSubtype !== null) {
                    $builder->setSourceSubtype($sourceSubtype);
                }
                if ($note !== null) {
                    $builder->setNote($note);
                }

                $builder = $build($eventType, $builder);
                $entry = $builder->save();

                $this->markAccountingStatus($source, 'posted', $entry);
                $this->syncAccountingQueue($sourceType, $sourceId, 'posted');

                return AccountingResult::success($entry);
            });
        } catch (\Throwable $exception) {
            // Course entre deux requÃªtes : l'index unique de journal_entries est
            // le garde-fou final. Si l'Ã©criture existe dÃ©sormais, l'Ã©vÃ©nement est
            // considÃ©rÃ© comme comptabilisÃ©.
            $existing = $this->activeJournalInFamily($sourceType, $sourceId, $eventFamily);
            if ($existing) {
                $this->markAccountingStatus($source, 'posted', $existing);
                $this->syncAccountingQueue($sourceType, $sourceId, 'posted');

                return AccountingResult::success($existing);
            }

            $status = $exception instanceof \App\Exceptions\ClosedPeriodException ? 'pending' : 'failed';
            $this->markAccountingStatus($source, $status, null, $exception->getMessage());
            $this->syncAccountingQueue($sourceType, $sourceId, $status, $exception->getMessage());

            return AccountingResult::failed($exception->getMessage());
        }
    }

    /**
     * Contrepasse toutes les Ã©critures actives de la piÃ¨ce via le moteur.
     */
    protected function reverseJournals(Model $source): AccountingResult
    {
        if (!app(AccountingModeService::class)->isDoubleEntryAuthoritative()) {
            return AccountingResult::skippedLegacyMode();
        }

        $sourceType = get_class($source);
        $sourceId = (int) $source->getKey();

        try {
            $result = app(AccountingService::class)->reverseTransaction($sourceType, $sourceId);
        } catch (\Throwable $exception) {
            $status = $exception instanceof \App\Exceptions\ClosedPeriodException ? 'pending' : 'failed';
            $this->markAccountingStatus($source, $status, null, $exception->getMessage());
            $this->syncAccountingQueue($sourceType, $sourceId, $status, $exception->getMessage());

            return AccountingResult::failed($exception->getMessage());
        }

        if ($result->isPosted()) {
            $this->markAccountingStatus($source, 'reversed', $result->journalEntry);
            $this->syncAccountingQueue($sourceType, $sourceId, 'reversed');
        }

        return $result;
    }

    private function activeJournalInFamily(string $sourceType, int $sourceId, string $eventFamily): ?JournalEntry
    {
        $entries = JournalEntry::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->orderByDesc('id')
            ->get();

        foreach ($entries as $entry) {
            if (!$this->eventBelongsToFamily((string) $entry->event_type, $eventFamily)) {
                continue;
            }
            if ($this->isReversed($entry)) {
                continue;
            }

            return $entry;
        }

        return null;
    }

    private function eventBelongsToFamily(string $eventType, string $eventFamily): bool
    {
        return $eventType === $eventFamily
            || preg_match('/^' . preg_quote($eventFamily, '/') . '_[0-9]+$/', $eventType) === 1;
    }

    private function isReversed(JournalEntry $entry): bool
    {
        if (preg_match('/_(reversed|reversal|deleted)$/', (string) $entry->event_type)) {
            return true;
        }

        if (!Schema::hasColumn('journal_entries', 'related_journal_entry_id')) {
            return false;
        }

        return JournalEntry::where('related_journal_entry_id', $entry->id)->exists();
    }

    private function nextEventInFamily(string $sourceType, int $sourceId, string $eventFamily): string
    {
        $events = JournalEntry::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->pluck('event_type')
            ->all();

        if (!in_array($eventFamily, $events, true)) {
            return $eventFamily;
        }

        $sequence = 2;
        while (in_array($eventFamily . '_' . $sequence, $events, true)) {
            $sequence++;
        }

        return $eventFamily . '_' . $sequence;
    }

    private function markAccountingStatus(
        Model $source,
        string $status,
        ?JournalEntry $entry = null,
        ?string $error = null
    ): void {
        $table = $source->getTable();
        $attributes = [];

        if (Schema::hasColumn($table, 'accounting_status')) {
            $attributes['accounting_status'] = $status;
        }
        if (Schema::hasColumn($table, 'journal_entry_id')) {
            $attributes['journal_entry_id'] = $entry?->id;
        }
        if (Schema::hasColumn($table, 'accounting_posted_at')) {
            $attributes['accounting_posted_at'] = $entry ? now() : null;
        }
        if (Schema::hasColumn($table, 'accounting_error')) {
            $attributes['accounting_error'] = $error;
        }

        if ($attributes === []) {
            return;
        }

        $source->forceFill($attributes)->saveQuietly();
    }

    private function syncAccountingQueue(string $sourceType, int $sourceId, string $status, ?string $error = null): void
    {
        if (!Schema::hasTable('accounting_sync_queue')) {
            return;
        }

        $queue = AccountingSyncQueue::firstOrNew([
            'source_type' => $sourceType,
            'source_id' => $sourceId,
        ]);

        $queue->status = $status;
        $queue->last_attempt_at = now();

        if ($status === 'failed') {
            $queue->attempts = (int) $queue->attempts + 1;
            $queue->last_error = $error;
        } elseif ($status === 'pending' && $error !== null) {
            // PÃ©riode comptable clÃ´turÃ©e : l'Ã©criture attend une rÃ©ouverture,
            // ce n'est pas un Ã©chec dÃ©finitif.
            $queue->last_error = $error;
        } else {
            $queue->last_error = null;
        }

        if ($status === 'posted') {
            $queue->last_success_at = now();
            $queue->resolved_at = now();
            $queue->posted_at = $queue->posted_at ?: now();
        }

        if ($status === 'reversed') {
            $queue->resolved_at = now();
        }

        $queue->save();
    }
}

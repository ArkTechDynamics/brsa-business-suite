<?php

namespace Tests\Unit\BrsaModules\Accounting;

use App\Models\AccountingConfig;
use App\Models\JournalEntry;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\TestCase;

/**
 * Base des tests comptables des modules BRSA.
 *
 * Démarre l'application Laravel réelle (connexion MariaDB de développement),
 * ouvre une transaction par test et l'annule systématiquement : aucune donnée
 * de test n'est persistée.
 */
abstract class ModuleAccountingTestCase extends TestCase
{
    protected static ?Application $app = null;

    private static bool $handlerCleanupPending = false;

    private bool $transactionOpen = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (self::$app === null) {
            self::$app = require dirname(__DIR__, 4) . '/bootstrap/app.php';
            self::$app->make(Kernel::class)->bootstrap();
            // Laravel installe son gestionnaire d'erreurs/exceptions global :
            // PHPUnit le signale comme "risky" s'il n'est pas retiré en fin de test.
            self::$handlerCleanupPending = true;
        }

        DB::beginTransaction();
        $this->transactionOpen = true;

        if (! AccountingConfig::find(1)) {
            // La base de test n'est pas une installation complète : provisionner
            // le plan comptable minimal avant d'activer les tests.
            app(\App\Services\CleanInstallationAccountingInitializer::class)->initialize();
        }

        $config = AccountingConfig::find(1);
        if ($config) {
            $config->enabled = true;
            $config->status = 'active';
            // Rendre les tests indépendants de la date d'activation de la base.
            $config->cutover_at = now()->subYear();
            $config->start_date = now()->subYear()->toDateString();
            $config->saveQuietly();
        }
    }

    protected function tearDown(): void
    {
        if ($this->transactionOpen) {
            DB::rollBack();
            $this->transactionOpen = false;
        }

        parent::tearDown();

        if (self::$handlerCleanupPending) {
            restore_error_handler();
            restore_exception_handler();
            self::$handlerCleanupPending = false;
        }
    }

    protected function assertJournalBalanced(JournalEntry $entry): void
    {
        $debit = '0.0000';
        $credit = '0.0000';

        foreach ($entry->lines as $line) {
            $debit = bcadd($debit, (string) $line->debit, 4);
            $credit = bcadd($credit, (string) $line->credit, 4);
        }

        $this->assertSame(
            0,
            bccomp($debit, $credit, 4),
            "Écriture déséquilibrée : débit {$debit} / crédit {$credit}"
        );
    }
}

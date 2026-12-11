<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

abstract class FeatureTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function setUpTraits()
    {
        $this->assertUsingATestDatabase();

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (!\Illuminate\Support\Facades\Schema::hasTable('migrations')) {
            $this->markTestSkipped(
                'Base de test non migrée : exécuter php artisan migrate avec DB_DATABASE=test_brsa_suite.'
            );
        }
    }

    /**
     * Garde-fou : les tests HTTP ne doivent jamais écrire dans brsa_suite.
     */
    private function assertUsingATestDatabase(): void
    {
        $database = (string) config('database.connections.mysql.database');

        if (!str_starts_with($database, 'test')) {
            throw new \RuntimeException(
                "Refus d'exécuter les tests sur la base [{$database}] : seule une base préfixée test_ est autorisée."
            );
        }
    }
}

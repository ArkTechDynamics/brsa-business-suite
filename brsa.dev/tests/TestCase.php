<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Crée l'application Laravel pour chaque test.
     */
    public function createApplication(): Application
    {
        $this->guardDatabaseEnvironment();

        /** @var Application $app */
        $app = require __DIR__ . '/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    /**
     * Les tests ne doivent jamais toucher la base de développement brsa_suite.
     * On réaffirme la configuration de tests/phpunit.xml à chaque création
     * d'application : certains fichiers de tests peuvent modifier putenv()/$_ENV
     * et laisser fuiter leur configuration vers les tests suivants.
     */
    private function guardDatabaseEnvironment(): void
    {
        $values = [
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_DATABASE' => 'test_brsa_suite',
            'DB_USERNAME' => 'brsa',
            'DB_PASSWORD' => 'brsa',
        ];

        foreach ($values as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

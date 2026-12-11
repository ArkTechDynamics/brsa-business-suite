<?php

namespace Tests\Unit\BrsaModules\Helpdesk;

use Modules\Helpdesk\Support\Duration;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DurationTest extends TestCase
{
    #[DataProvider('durationProvider')]
    public function test_human_formats_minutes(int|float|null $minutes, string $expected): void
    {
        $this->assertSame($expected, Duration::human($minutes));
    }

    /**
     * @return array<string, array{0: int|float|null, 1: string}>
     */
    public static function durationProvider(): array
    {
        return [
            'null' => [null, '—'],
            'zéro' => [0, '0 min'],
            'minutes seules' => [30, '30 min'],
            'borne 59 min' => [59, '59 min'],
            'une heure pile' => [60, '1 h'],
            'heure et demie' => [90, '1 h 30 min'],
            'deux heures' => [120, '2 h'],
            'une journée' => [1440, '1 j'],
            'jour et heure' => [1500, '1 j 1 h'],
            'deux jours' => [2880, '2 j'],
            'négatif affiché en valeur absolue' => [-90, '1 h 30 min'],
            'arrondi supérieur' => [59.6, '1 h'],
            'les minutes sont omises dès qu’il y a des jours' => [1441, '1 j'],
        ];
    }
}

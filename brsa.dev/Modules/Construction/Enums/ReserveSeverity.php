<?php

namespace Modules\Construction\Enums;

enum ReserveSeverity: string
{
    case Minor = 'minor';
    case Major = 'major';
    case Blocking = 'blocking';

    public function label(): string
    {
        return match ($this) {
            self::Minor => 'Mineure',
            self::Major => 'Majeure',
            self::Blocking => 'Bloquante',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Minor => 'secondary',
            self::Major => 'warning',
            self::Blocking => 'danger',
        };
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::cases() as $case) {
            $labels[$case->value] = $case->label();
        }

        return $labels;
    }
}

<?php

namespace Modules\Construction\Enums;

enum AcceptanceType: string
{
    case Provisional = 'provisional';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Provisional => 'Réception provisoire',
            self::Final => 'Réception définitive',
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

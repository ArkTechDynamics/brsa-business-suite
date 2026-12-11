<?php

namespace Modules\Construction\Enums;

enum AcceptanceStatus: string
{
    case Draft = 'draft';
    case Signed = 'signed';
    case Effective = 'effective';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Signed => 'Signée',
            self::Effective => 'Effective',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Signed => 'info',
            self::Effective => 'success',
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

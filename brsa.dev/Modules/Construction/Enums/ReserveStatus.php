<?php

namespace Modules\Construction\Enums;

enum ReserveStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Lifted = 'lifted';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Ouverte',
            self::InProgress => 'En cours de levée',
            self::Lifted => 'Levée',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'danger',
            self::InProgress => 'warning',
            self::Lifted => 'success',
        };
    }

    public function isOpen(): bool
    {
        return $this !== self::Lifted;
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

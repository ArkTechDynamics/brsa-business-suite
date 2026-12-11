<?php

namespace Modules\Construction\Enums;

enum SubcontractStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Terminated = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Active => 'Actif',
            self::InProgress => 'En cours',
            self::Completed => 'Terminé',
            self::Terminated => 'Résilié',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Active => 'info',
            self::InProgress => 'primary',
            self::Completed => 'success',
            self::Terminated => 'danger',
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

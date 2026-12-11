<?php

namespace Modules\RealEstate\Enums;

enum MandateStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Expired = 'expired';
    case Terminated = 'terminated';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Active => 'Actif',
            self::Expired => 'Expiré',
            self::Terminated => 'Résilié',
            self::Completed => 'Réalisé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Active => 'success',
            self::Expired => 'warning',
            self::Terminated => 'danger',
            self::Completed => 'dark',
        };
    }
}

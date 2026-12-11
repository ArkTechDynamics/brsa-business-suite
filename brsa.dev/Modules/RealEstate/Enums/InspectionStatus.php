<?php

namespace Modules\RealEstate\Enums;

enum InspectionStatus: string
{
    case Draft = 'draft';
    case Completed = 'completed';
    case Validated = 'validated';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Completed => 'Réalisé',
            self::Validated => 'Validé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Completed => 'info',
            self::Validated => 'success',
        };
    }
}

<?php

namespace Modules\Fleet\Enums;

enum IncidentSeverity: string
{
    case Minor = 'minor';
    case Moderate = 'moderate';
    case Major = 'major';

    public function label(): string
    {
        return match ($this) {
            self::Minor => 'Mineure',
            self::Moderate => 'Modérée',
            self::Major => 'Majeure',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Minor => 'secondary',
            self::Moderate => 'warning',
            self::Major => 'danger',
        };
    }
}

<?php

namespace Modules\Fleet\Enums;

enum IncidentType: string
{
    case Accident = 'accident';
    case Breakdown = 'breakdown';
    case Violation = 'violation';
    case Theft = 'theft';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Accident => 'Accident',
            self::Breakdown => 'Panne',
            self::Violation => 'Infraction',
            self::Theft => 'Vol',
            self::Other => 'Autre',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Accident => 'danger',
            self::Breakdown => 'warning',
            self::Violation => 'info',
            self::Theft => 'dark',
            self::Other => 'secondary',
        };
    }
}

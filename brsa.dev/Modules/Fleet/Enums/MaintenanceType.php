<?php

namespace Modules\Fleet\Enums;

enum MaintenanceType: string
{
    case Preventive = 'preventive';
    case Corrective = 'corrective';
    case TechnicalVisit = 'technical_visit';
    case Tire = 'tire';
    case Bodywork = 'bodywork';

    public function label(): string
    {
        return match ($this) {
            self::Preventive => 'Entretien préventif',
            self::Corrective => 'Réparation corrective',
            self::TechnicalVisit => 'Visite technique',
            self::Tire => 'Pneumatiques',
            self::Bodywork => 'Carrosserie',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Preventive => 'success',
            self::Corrective => 'danger',
            self::TechnicalVisit => 'info',
            self::Tire => 'secondary',
            self::Bodywork => 'warning',
        };
    }
}

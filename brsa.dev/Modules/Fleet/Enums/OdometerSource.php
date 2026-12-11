<?php

namespace Modules\Fleet\Enums;

enum OdometerSource: string
{
    case Manual = 'manual';
    case Fuel = 'fuel';
    case Maintenance = 'maintenance';
    case Assignment = 'assignment';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Saisie manuelle',
            self::Fuel => 'Plein de carburant',
            self::Maintenance => 'Entretien',
            self::Assignment => 'Affectation',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Manual => 'secondary',
            self::Fuel => 'primary',
            self::Maintenance => 'warning',
            self::Assignment => 'info',
        };
    }
}

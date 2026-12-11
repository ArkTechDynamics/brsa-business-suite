<?php

namespace Modules\Fleet\Enums;

enum VehicleStatus: string
{
    case Available = 'available';
    case Assigned = 'assigned';
    case Maintenance = 'maintenance';
    case OutOfService = 'out_of_service';
    case Sold = 'sold';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Assigned => 'Affecté',
            self::Maintenance => 'En maintenance',
            self::OutOfService => 'Hors service',
            self::Sold => 'Vendu / archivé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Assigned => 'info',
            self::Maintenance => 'warning',
            self::OutOfService => 'danger',
            self::Sold => 'dark',
        };
    }
}

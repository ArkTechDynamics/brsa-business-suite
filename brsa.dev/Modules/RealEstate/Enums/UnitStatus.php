<?php

namespace Modules\RealEstate\Enums;

enum UnitStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Rented = 'rented';
    case Sold = 'sold';
    case Maintenance = 'maintenance';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Reserved => 'Réservé',
            self::Rented => 'Loué',
            self::Sold => 'Vendu',
            self::Maintenance => 'En travaux',
            self::Inactive => 'Inactif',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Reserved => 'info',
            self::Rented => 'primary',
            self::Sold => 'dark',
            self::Maintenance => 'warning',
            self::Inactive => 'secondary',
        };
    }
}

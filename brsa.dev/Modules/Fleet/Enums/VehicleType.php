<?php

namespace Modules\Fleet\Enums;

enum VehicleType: string
{
    case Car = 'car';
    case Pickup = 'pickup';
    case Truck = 'truck';
    case Van = 'van';
    case Bus = 'bus';
    case Motorcycle = 'motorcycle';
    case Equipment = 'equipment';

    public function label(): string
    {
        return match ($this) {
            self::Car => 'Voiture',
            self::Pickup => 'Pick-up',
            self::Truck => 'Camion',
            self::Van => 'Fourgon',
            self::Bus => 'Bus',
            self::Motorcycle => 'Moto',
            self::Equipment => 'Engin / équipement',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Car => 'primary',
            self::Pickup => 'info',
            self::Truck => 'dark',
            self::Van => 'secondary',
            self::Bus => 'warning',
            self::Motorcycle => 'success',
            self::Equipment => 'danger',
        };
    }
}

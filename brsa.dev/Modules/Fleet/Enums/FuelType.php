<?php

namespace Modules\Fleet\Enums;

enum FuelType: string
{
    case Diesel = 'diesel';
    case Gasoline = 'gasoline';
    case Hybrid = 'hybrid';
    case Electric = 'electric';

    public function label(): string
    {
        return match ($this) {
            self::Diesel => 'Gazole',
            self::Gasoline => 'Essence',
            self::Hybrid => 'Hybride',
            self::Electric => 'Électrique',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Diesel => 'dark',
            self::Gasoline => 'warning',
            self::Hybrid => 'info',
            self::Electric => 'success',
        };
    }
}

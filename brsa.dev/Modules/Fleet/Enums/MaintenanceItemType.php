<?php

namespace Modules\Fleet\Enums;

enum MaintenanceItemType: string
{
    case Part = 'part';
    case Labor = 'labor';
    case Service = 'service';

    public function label(): string
    {
        return match ($this) {
            self::Part => 'Pièce',
            self::Labor => 'Main-d\'œuvre',
            self::Service => 'Service',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Part => 'primary',
            self::Labor => 'info',
            self::Service => 'secondary',
        };
    }
}

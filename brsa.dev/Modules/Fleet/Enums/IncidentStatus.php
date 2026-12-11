<?php

namespace Modules\Fleet\Enums;

enum IncidentStatus: string
{
    case Open = 'open';
    case InRepair = 'in_repair';
    case Claimed = 'claimed';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Ouvert',
            self::InRepair => 'En réparation',
            self::Claimed => 'Déclaré assurance',
            self::Closed => 'Clôturé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'danger',
            self::InRepair => 'warning',
            self::Claimed => 'info',
            self::Closed => 'success',
        };
    }
}

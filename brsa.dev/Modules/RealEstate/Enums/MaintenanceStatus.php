<?php

namespace Modules\RealEstate\Enums;

enum MaintenanceStatus: string
{
    case Reported = 'reported';
    case Approved = 'approved';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Reported => 'Signalé',
            self::Approved => 'Approuvé',
            self::InProgress => 'En cours',
            self::Completed => 'Terminé',
            self::Cancelled => 'Annulé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Reported => 'warning',
            self::Approved => 'info',
            self::InProgress => 'primary',
            self::Completed => 'success',
            self::Cancelled => 'dark',
        };
    }
}

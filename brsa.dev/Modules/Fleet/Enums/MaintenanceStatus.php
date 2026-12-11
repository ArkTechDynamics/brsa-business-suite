<?php

namespace Modules\Fleet\Enums;

enum MaintenanceStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Demandé',
            self::Approved => 'Approuvé',
            self::Scheduled => 'Planifié',
            self::InProgress => 'En cours',
            self::Completed => 'Terminé',
            self::Cancelled => 'Annulé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Requested => 'secondary',
            self::Approved => 'info',
            self::Scheduled => 'primary',
            self::InProgress => 'warning',
            self::Completed => 'success',
            self::Cancelled => 'danger',
        };
    }

    public function isOpen(): bool
    {
        return !in_array($this, [self::Completed, self::Cancelled], true);
    }
}

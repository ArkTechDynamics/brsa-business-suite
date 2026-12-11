<?php

namespace Modules\RealEstate\Enums;

enum ScheduleStatus: string
{
    case Pending = 'pending';
    case Invoiced = 'invoiced';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Late = 'late';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'À facturer',
            self::Invoiced => 'Facturé',
            self::PartiallyPaid => 'Partiellement payé',
            self::Paid => 'Payé',
            self::Late => 'En retard',
            self::Cancelled => 'Annulé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Invoiced => 'info',
            self::PartiallyPaid => 'warning',
            self::Paid => 'success',
            self::Late => 'danger',
            self::Cancelled => 'dark',
        };
    }
}

<?php

namespace Modules\RealEstate\Enums;

enum OwnerStatementStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Approved => 'Approuvé',
            self::Paid => 'Reversé',
            self::Cancelled => 'Annulé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Approved => 'info',
            self::Paid => 'success',
            self::Cancelled => 'dark',
        };
    }
}

<?php

namespace Modules\RealEstate\Enums;

enum SaleDealStatus: string
{
    case Prospect = 'prospect';
    case Offer = 'offer';
    case Agreement = 'agreement';
    case Notary = 'notary';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Prospect => 'Prospect',
            self::Offer => 'Offre',
            self::Agreement => 'Accord',
            self::Notary => 'Notaire',
            self::Completed => 'Réalisée',
            self::Cancelled => 'Annulée',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Prospect => 'secondary',
            self::Offer => 'info',
            self::Agreement => 'primary',
            self::Notary => 'warning',
            self::Completed => 'success',
            self::Cancelled => 'dark',
        };
    }
}

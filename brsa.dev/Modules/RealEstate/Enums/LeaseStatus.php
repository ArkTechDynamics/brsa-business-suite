<?php

namespace Modules\RealEstate\Enums;

enum LeaseStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case RenewalDue = 'renewal_due';
    case Terminated = 'terminated';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Active => 'En cours',
            self::RenewalDue => 'Renouvellement à traiter',
            self::Terminated => 'Résilié',
            self::Expired => 'Échu',
            self::Cancelled => 'Annulé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Active => 'success',
            self::RenewalDue => 'warning',
            self::Terminated => 'danger',
            self::Expired => 'dark',
            self::Cancelled => 'secondary',
        };
    }
}

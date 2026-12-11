<?php

namespace Modules\Fleet\Enums;

enum OwnershipType: string
{
    case Owned = 'owned';
    case Leased = 'leased';
    case Rented = 'rented';

    public function label(): string
    {
        return match ($this) {
            self::Owned => 'Propriété',
            self::Leased => 'Crédit-bail',
            self::Rented => 'Location',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Owned => 'success',
            self::Leased => 'info',
            self::Rented => 'warning',
        };
    }
}

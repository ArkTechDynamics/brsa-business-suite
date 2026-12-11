<?php

namespace Modules\Dms\Enums;

enum DocumentStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Actif',
            self::Archived => 'Archivé',
            self::Expired => 'Expiré',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Archived => 'secondary',
            self::Expired => 'warning',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}

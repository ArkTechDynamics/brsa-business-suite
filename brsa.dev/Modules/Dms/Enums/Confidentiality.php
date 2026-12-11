<?php

namespace Modules\Dms\Enums;

enum Confidentiality: string
{
    case Public = 'public';
    case Internal = 'internal';
    case Confidential = 'confidential';
    case Restricted = 'restricted';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Public',
            self::Internal => 'Interne',
            self::Confidential => 'Confidentiel',
            self::Restricted => 'Restreint',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Public => 'secondary',
            self::Internal => 'info',
            self::Confidential => 'warning',
            self::Restricted => 'danger',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}

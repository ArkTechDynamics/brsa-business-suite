<?php

namespace Modules\Crm\Enums;

enum LeadStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case Unqualified = 'unqualified';
    case Converted = 'converted';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nouveau',
            self::Contacted => 'Contacté',
            self::Qualified => 'Qualifié',
            self::Unqualified => 'Non qualifié',
            self::Converted => 'Converti',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'secondary',
            self::Contacted => 'info',
            self::Qualified => 'primary',
            self::Unqualified => 'danger',
            self::Converted => 'success',
        };
    }

    public static function options(): array
    {
        return array_combine(
            array_map(fn (self $case) => $case->value, self::cases()),
            array_map(fn (self $case) => $case->label(), self::cases())
        );
    }
}

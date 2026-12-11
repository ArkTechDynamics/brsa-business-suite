<?php

namespace Modules\RealEstate\Enums;

enum CommissionStatus: string
{
    case Pending = 'pending';
    case Invoiced = 'invoiced';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'À facturer',
            self::Invoiced => 'Facturée',
            self::Paid => 'Payée',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Invoiced => 'info',
            self::Paid => 'success',
        };
    }
}

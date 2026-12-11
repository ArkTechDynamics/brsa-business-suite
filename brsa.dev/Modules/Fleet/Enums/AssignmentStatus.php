<?php

namespace Modules\Fleet\Enums;

enum AssignmentStatus: string
{
    case Active = 'active';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'En cours',
            self::Closed => 'Clôturée',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'info',
            self::Closed => 'secondary',
        };
    }
}

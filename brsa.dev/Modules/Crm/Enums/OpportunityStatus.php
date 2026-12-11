<?php

namespace Modules\Crm\Enums;

enum OpportunityStatus: string
{
    case Open = 'open';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'En cours',
            self::Won => 'Gagnée',
            self::Lost => 'Perdue',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'primary',
            self::Won => 'success',
            self::Lost => 'danger',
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

<?php

namespace Modules\Crm\Enums;

enum StageType: string
{
    case Open = 'open';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Étape ouverte',
            self::Won => 'Étape gagnée',
            self::Lost => 'Étape perdue',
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

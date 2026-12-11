<?php

namespace Modules\Crm\Enums;

enum ActivityType: string
{
    case Call = 'call';
    case Meeting = 'meeting';
    case Email = 'email';
    case Whatsapp = 'whatsapp';
    case Visit = 'visit';
    case Demo = 'demo';
    case Task = 'task';

    public function label(): string
    {
        return match ($this) {
            self::Call => 'Appel',
            self::Meeting => 'Réunion',
            self::Email => 'Email',
            self::Whatsapp => 'WhatsApp',
            self::Visit => 'Visite',
            self::Demo => 'Démonstration',
            self::Task => 'Tâche',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Call => 'ti-phone',
            self::Meeting => 'ti-users',
            self::Email => 'ti-mail',
            self::Whatsapp => 'ti-brand-whatsapp',
            self::Visit => 'ti-map-pin',
            self::Demo => 'ti-presentation',
            self::Task => 'ti-checkbox',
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

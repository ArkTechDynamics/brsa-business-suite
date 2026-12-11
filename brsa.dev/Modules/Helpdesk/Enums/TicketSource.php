<?php

namespace Modules\Helpdesk\Enums;

enum TicketSource: string
{
    case PORTAL = 'portal';
    case EMAIL = 'email';
    case PHONE = 'phone';
    case WALK_IN = 'walk_in';
    case INTERNAL = 'internal';

    public function label(): string
    {
        return match ($this) {
            self::PORTAL => __('Portail client'),
            self::EMAIL => __('Email'),
            self::PHONE => __('Téléphone'),
            self::WALK_IN => __('Accueil / sur place'),
            self::INTERNAL => __('Interne'),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}

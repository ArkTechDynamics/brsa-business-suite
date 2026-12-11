<?php

namespace Modules\Helpdesk\Enums;

enum KbArticleVisibility: string
{
    case INTERNAL = 'internal';
    case PORTAL = 'portal';
    case PUBLIC = 'public';

    public function label(): string
    {
        return match ($this) {
            self::INTERNAL => __('Interne'),
            self::PORTAL => __('Portail client'),
            self::PUBLIC => __('Public'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::INTERNAL => 'secondary',
            self::PORTAL => 'info',
            self::PUBLIC => 'success',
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

<?php

namespace Modules\Construction\Enums;

enum VariationOrderStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Applied = 'applied';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Submitted => 'Soumis',
            self::Approved => 'Approuvé',
            self::Rejected => 'Rejeté',
            self::Applied => 'Appliqué',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Submitted => 'info',
            self::Approved => 'primary',
            self::Rejected => 'danger',
            self::Applied => 'success',
        };
    }

    /** Avenants qui entrent dans le plafond contractuel. */
    public function countsInCeiling(): bool
    {
        return in_array($this, [self::Approved, self::Applied], true);
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::cases() as $case) {
            $labels[$case->value] = $case->label();
        }

        return $labels;
    }
}

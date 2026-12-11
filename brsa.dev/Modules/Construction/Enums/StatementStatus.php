<?php

namespace Modules\Construction\Enums;

enum StatementStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Certified = 'certified';
    case Invoiced = 'invoiced';
    case Paid = 'paid';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Submitted => 'Soumise',
            self::Approved => 'Approuvée',
            self::Certified => 'Certifiée',
            self::Invoiced => 'Facturée',
            self::Paid => 'Payée',
            self::Rejected => 'Rejetée',
            self::Cancelled => 'Annulée',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Submitted => 'info',
            self::Approved => 'primary',
            self::Certified => 'warning',
            self::Invoiced => 'success',
            self::Paid => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'dark',
        };
    }

    /** Statuts qui verrouillent les quantités cumulées (R-BTP-04). */
    public function isLocked(): bool
    {
        return in_array($this, [self::Certified, self::Invoiced, self::Paid], true);
    }

    /** Statuts comptabilisés dans le cumul certifié. */
    public function isCertified(): bool
    {
        return in_array($this, [self::Certified, self::Invoiced, self::Paid], true);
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

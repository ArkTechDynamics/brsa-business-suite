<?php

namespace Modules\Portal\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Paid = 'paid';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public static function fromString(?string $value): self
    {
        $value = strtolower(trim((string) $value));

        return self::tryFrom($value) ?? self::Pending;
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Paid, self::Failed, self::Cancelled, self::Expired], true);
    }

    public function isSuccessful(): bool
    {
        return $this === self::Paid;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Processing => 'En cours',
            self::Paid => 'Payé',
            self::Failed => 'Échoué',
            self::Cancelled => 'Annulé',
            self::Expired => 'Expiré',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Processing => 'info',
            self::Paid => 'success',
            self::Failed => 'danger',
            self::Cancelled => 'warning',
            self::Expired => 'dark',
        };
    }
}

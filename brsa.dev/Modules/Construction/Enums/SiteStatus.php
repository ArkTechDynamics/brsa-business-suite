<?php

namespace Modules\Construction\Enums;

enum SiteStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case InProgress = 'in_progress';
    case Suspended = 'suspended';
    case Completed = 'completed';
    case ProvisionalAccepted = 'provisional_accepted';
    case FinalAccepted = 'final_accepted';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Open => 'Ouvert',
            self::InProgress => 'En cours',
            self::Suspended => 'Suspendu',
            self::Completed => 'Travaux terminés',
            self::ProvisionalAccepted => 'Réception provisoire',
            self::FinalAccepted => 'Réception définitive',
            self::Closed => 'Clôturé',
            self::Cancelled => 'Annulé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Open => 'info',
            self::InProgress => 'primary',
            self::Suspended => 'warning',
            self::Completed => 'success',
            self::ProvisionalAccepted => 'success',
            self::FinalAccepted => 'success',
            self::Closed => 'dark',
            self::Cancelled => 'danger',
        };
    }

    /** @return array<int, self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Open, self::Cancelled],
            self::Open => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Suspended, self::Completed, self::Cancelled],
            self::Suspended => [self::InProgress, self::Cancelled],
            self::Completed => [self::ProvisionalAccepted],
            self::ProvisionalAccepted => [self::FinalAccepted],
            self::FinalAccepted => [self::Closed],
            self::Closed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Open, self::InProgress, self::Suspended], true);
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

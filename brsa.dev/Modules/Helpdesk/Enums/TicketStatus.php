<?php

namespace Modules\Helpdesk\Enums;

enum TicketStatus: string
{
    case NEW = 'new';
    case OPEN = 'open';
    case PENDING = 'pending';
    case ON_HOLD = 'on_hold';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';
    case REOPENED = 'reopened';

    public function label(): string
    {
        return match ($this) {
            self::NEW => __('Nouveau'),
            self::OPEN => __('Ouvert'),
            self::PENDING => __('En attente client'),
            self::ON_HOLD => __('En attente interne'),
            self::RESOLVED => __('Résolu'),
            self::CLOSED => __('Clôturé'),
            self::REOPENED => __('Réouvert'),
        };
    }

    /**
     * Couleur Bootstrap utilisée par les badges de l'interface.
     */
    public function color(): string
    {
        return match ($this) {
            self::NEW => 'info',
            self::OPEN => 'primary',
            self::PENDING => 'warning',
            self::ON_HOLD => 'secondary',
            self::RESOLVED => 'success',
            self::CLOSED => 'dark',
            self::REOPENED => 'danger',
        };
    }

    public function isOpen(): bool
    {
        return !in_array($this, [self::RESOLVED, self::CLOSED], true);
    }

    /**
     * Transitions autorisées (cf. spec Helpdesk 6.4).
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::NEW => [self::OPEN, self::PENDING, self::ON_HOLD, self::RESOLVED],
            self::OPEN => [self::PENDING, self::ON_HOLD, self::RESOLVED, self::CLOSED],
            self::PENDING => [self::OPEN, self::ON_HOLD, self::RESOLVED, self::CLOSED],
            self::ON_HOLD => [self::OPEN, self::PENDING, self::RESOLVED, self::CLOSED],
            self::RESOLVED => [self::CLOSED, self::REOPENED, self::OPEN],
            self::CLOSED => [self::REOPENED],
            self::REOPENED => [self::OPEN, self::PENDING, self::ON_HOLD, self::RESOLVED, self::CLOSED],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return $this !== $status && in_array($status, $this->allowedTransitions(), true);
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

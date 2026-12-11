<?php

namespace App\Tenancy;

/**
 * Lifecycle states of a tenant.
 *
 * pending -> provisioning -> active <-> suspended -> archived
 *
 * The state is stored centrally (landlord database) and is the single source
 * of truth for whether a tenant database may serve traffic.
 */
enum TenantStatus: string
{
    case Pending = 'pending';
    case Provisioning = 'provisioning';
    case Active = 'active';
    case Suspended = 'suspended';
    case Archived = 'archived';

    /**
     * Only an active tenant may serve HTTP/API traffic.
     */
    public function canServe(): bool
    {
        return $this === self::Active;
    }

    /**
     * Provisioning is allowed for a new tenant or a retried provisioning.
     */
    public function canProvision(): bool
    {
        return $this === self::Pending || $this === self::Provisioning;
    }

    /**
     * An archived tenant is kept for legal retention but is read-only.
     */
    public function isTerminal(): bool
    {
        return $this === self::Archived;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Provisioning => 'Provisionnement',
            self::Active => 'Actif',
            self::Suspended => 'Suspendu',
            self::Archived => 'Archivé',
        };
    }
}

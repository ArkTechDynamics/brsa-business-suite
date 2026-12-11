<?php

namespace App\Tenancy;

/**
 * Catalogue des offres commerciales BRSA.
 *
 * Cet enum est le catalogue stable côté code. Les droits réels (modules,
 * fonctionnalités, quotas, prix) sont définis dans config/tenancy_brsa.php
 * puis, en production, dans la table centrale `plans` : une offre peut être
 * modifiée sans redéploiement.
 */
enum TenantPlan: string
{
    case BrsaStart = 'brsa_start';
    case RealEstate = 'real_estate';
    case Construction = 'construction';
    case Transit = 'transit';
    case Logistics = 'logistics';
    case Business = 'business';
    case Enterprise = 'enterprise';

    public function label(): string
    {
        return match ($this) {
            self::BrsaStart => 'BRSA START',
            self::RealEstate => 'BRSA REAL ESTATE',
            self::Construction => 'BRSA CONSTRUCTION',
            self::Transit => 'BRSA TRANSIT',
            self::Logistics => 'BRSA LOGISTICS',
            self::Business => 'BRSA BUSINESS',
            self::Enterprise => 'BRSA ENTERPRISE',
        };
    }

    public function isEnterprise(): bool
    {
        return $this === self::Enterprise;
    }
}

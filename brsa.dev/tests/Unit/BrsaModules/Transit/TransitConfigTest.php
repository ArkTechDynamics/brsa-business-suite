<?php

namespace Tests\Unit\BrsaModules\Transit;

use Tests\TestCase;

class TransitConfigTest extends TestCase
{
    public function test_expected_configuration_sections_exist(): void
    {
        foreach ([
            'dossier_statuses',
            'dossier_types',
            'transport_modes',
            'party_roles',
            'document_types',
            'cost_types',
        ] as $key) {
            $this->assertIsArray(config("transit.{$key}"), "transit.{$key} manquant.");
            $this->assertNotEmpty(config("transit.{$key}"), "transit.{$key} vide.");
        }
    }

    public function test_every_label_is_a_non_empty_string(): void
    {
        foreach (['dossier_statuses', 'dossier_types', 'transport_modes', 'party_roles', 'document_types', 'cost_types'] as $key) {
            foreach (config("transit.{$key}") as $code => $label) {
                $this->assertNotSame('', trim((string) $label), "Libellé vide pour {$key}.{$code}.");
            }
        }
    }

    public function test_workflow_contains_the_core_statuses(): void
    {
        $statuses = config('transit.dossier_statuses');

        foreach (['draft', 'documentation', 'arrived', 'declared', 'liquidated', 'cleared', 'delivered', 'closed', 'on_hold', 'cancelled'] as $status) {
            $this->assertArrayHasKey($status, $statuses, "Statut {$status} absent du workflow Transit.");
        }
    }

    public function test_party_roles_contain_the_shipping_chain(): void
    {
        $roles = config('transit.party_roles');

        foreach (['shipper', 'consignee', 'notify_party', 'carrier', 'customs_broker'] as $role) {
            $this->assertArrayHasKey($role, $roles);
        }
    }
}

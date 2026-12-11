<?php

namespace Tests\Feature\BrsaModules\Transit;

use Modules\Transit\Entities\TransitDossier;
use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class TransitWorkflowTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
    }

    public function test_store_creates_a_dossier_with_a_generated_reference(): void
    {
        $user = $this->userWithModule('transit');

        $response = $this->actingAs($user)->post(route('transit.dossiers.store'), [
            'reference_no' => null,
            'type' => 'import',
            'status' => 'draft',
            'regime' => 'IM4',
            'bl_number' => 'BL-QA-0001',
        ]);

        $dossier = TransitDossier::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('transit.dossiers.show', $dossier));
        $this->assertMatchesRegularExpression('/^TR-\d{8}-\d{4}$/', $dossier->reference_no);
        $this->assertSame('import', $dossier->type);
        $this->assertSame('draft', $dossier->status);
        $this->assertSame((int) $user->id, (int) $dossier->created_by);
        $this->assertDatabaseHas('transit_activities', [
            'dossier_id' => $dossier->id,
            'action' => 'created',
        ]);
    }

    public function test_store_requires_type_and_status(): void
    {
        $user = $this->userWithModule('transit');

        $this->actingAs($user)
            ->post(route('transit.dossiers.store'), [])
            ->assertSessionHasErrors(['type', 'status']);
    }

    /**
     * QA-TR-02 corrigé : sans clé « reference_no », une référence est générée.
     */
    public function test_store_without_reference_key_generates_a_reference(): void
    {
        $user = $this->userWithModule('transit');
        $before = TransitDossier::count();

        $this->actingAs($user)
            ->post(route('transit.dossiers.store'), [
                'type' => 'import',
                'status' => 'draft',
            ])
            ->assertRedirect();

        $this->assertSame($before + 1, TransitDossier::count());
        $this->assertMatchesRegularExpression(
            '/^TR-\d{8}-\d{4}$/',
            (string) TransitDossier::query()->latest('id')->value('reference_no')
        );
    }

    public function test_status_update_sets_workflow_dates_and_logs_activity(): void
    {
        $user = $this->userWithModule('transit');
        $dossier = $this->dossier();

        $this->actingAs($user)
            ->patch(route('transit.dossiers.status', $dossier), ['status' => 'cleared', 'reason' => 'Mainlevée obtenue.'])
            ->assertRedirect();

        $dossier->refresh();
        $this->assertSame('cleared', $dossier->status);
        $this->assertNotNull($dossier->cleared_at);
        $this->assertDatabaseHas('transit_activities', [
            'dossier_id' => $dossier->id,
            'action' => 'status_changed',
        ]);
    }

    /**
     * QA-TR-01 corrigé : sans clé « reason », le statut est mis à jour et journalisé.
     */
    public function test_status_update_without_reason_still_updates_and_logs(): void
    {
        $user = $this->userWithModule('transit');
        $dossier = $this->dossier();

        $this->actingAs($user)
            ->patch(route('transit.dossiers.status', $dossier), ['status' => 'cleared'])
            ->assertRedirect();

        $this->assertSame('cleared', $dossier->fresh()->status);
        $this->assertDatabaseHas('transit_activities', [
            'dossier_id' => $dossier->id,
            'action' => 'status_changed',
        ]);
    }

    public function test_on_hold_requires_a_reason(): void
    {
        $user = $this->userWithModule('transit');
        $dossier = $this->dossier();

        $this->actingAs($user)
            ->from(route('transit.dossiers.show', $dossier))
            ->patch(route('transit.dossiers.status', $dossier), ['status' => 'on_hold'])
            ->assertSessionHasErrors('reason');

        $this->assertSame('draft', $dossier->fresh()->status);
    }

    public function test_cancellation_stores_the_reason(): void
    {
        $user = $this->userWithModule('transit');
        $dossier = $this->dossier();

        $this->actingAs($user)
            ->patch(route('transit.dossiers.status', $dossier), [
                'status' => 'cancelled',
                'reason' => 'Annulé par le client.',
            ])
            ->assertRedirect();

        $dossier->refresh();
        $this->assertSame('cancelled', $dossier->status);
        $this->assertSame('Annulé par le client.', $dossier->cancellation_reason);
    }

    public function test_unknown_status_is_rejected_with_422(): void
    {
        $user = $this->userWithModule('transit');
        $dossier = $this->dossier();

        $this->actingAs($user)
            ->patch(route('transit.dossiers.status', $dossier), ['status' => 'not-a-status'])
            ->assertStatus(422);

        $this->assertSame('draft', $dossier->fresh()->status);
    }

    /**
     * QA-TR-03 corrigé : sans clé « label », un libellé par défaut est utilisé.
     */
    public function test_liquidation_line_without_label_uses_a_default_label(): void
    {
        $user = $this->userWithModule('transit');
        $dossier = $this->dossier();
        $declaration = $dossier->declarations()->create([]);

        $this->actingAs($user)
            ->post(route('transit.dossiers.declarations.lines.store', [$dossier, $declaration]), ['amount' => 1000])
            ->assertRedirect();

        $this->assertDatabaseHas('transit_liquidation_lines', [
            'declaration_id' => $declaration->id,
            'label' => 'Ligne de liquidation',
        ]);
    }

    public function test_destroy_soft_deletes_the_dossier(): void
    {
        $user = $this->userWithModule('transit');
        $dossier = $this->dossier();

        $this->actingAs($user)
            ->delete(route('transit.dossiers.destroy', $dossier))
            ->assertRedirect(route('transit.dossiers.index'));

        $this->assertSoftDeleted('transit_dossiers', ['id' => $dossier->id]);
    }

    private function dossier(array $overrides = []): TransitDossier
    {
        return TransitDossier::create(array_merge([
            'reference_no' => 'TR-QA-' . uniqid(),
            'type' => 'import',
            'status' => 'draft',
            'opened_at' => now()->toDateString(),
        ], $overrides));
    }
}

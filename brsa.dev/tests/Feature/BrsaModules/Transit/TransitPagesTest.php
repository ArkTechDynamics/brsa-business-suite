<?php

namespace Tests\Feature\BrsaModules\Transit;

use Modules\Transit\Entities\TransitDossier;
use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class TransitPagesTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('transit.dossiers.index'))->assertRedirect(route('login'));
        $this->get(route('transit.dossiers.create'))->assertRedirect(route('login'));
    }

    public function test_authorized_user_can_list_dossiers(): void
    {
        $user = $this->userWithModule('transit');

        $this->actingAs($user)
            ->get(route('transit.dossiers.index'))
            ->assertOk();
    }

    public function test_authorized_user_can_open_the_creation_form(): void
    {
        $user = $this->userWithModule('transit');

        $this->actingAs($user)
            ->get(route('transit.dossiers.create'))
            ->assertOk();
    }

    public function test_authorized_user_can_view_a_dossier(): void
    {
        $user = $this->userWithModule('transit');
        $dossier = $this->dossier();

        $this->actingAs($user)
            ->get(route('transit.dossiers.show', $dossier))
            ->assertOk()
            ->assertSee($dossier->reference_no);
    }

    public function test_authorized_user_can_open_the_edit_form(): void
    {
        $user = $this->userWithModule('transit');
        $dossier = $this->dossier();

        $this->actingAs($user)
            ->get(route('transit.dossiers.edit', $dossier))
            ->assertOk();
    }

    public function test_index_can_filter_by_status(): void
    {
        $user = $this->userWithModule('transit');
        $this->dossier(['status' => 'cleared', 'reference_no' => 'TR-QA-CLEARED']);
        $this->dossier(['status' => 'draft', 'reference_no' => 'TR-QA-DRAFT']);

        $response = $this->actingAs($user)->get(route('transit.dossiers.index', ['status' => 'cleared']));

        $response->assertOk();
        $response->assertSee('TR-QA-CLEARED');
        $response->assertDontSee('TR-QA-DRAFT');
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

<?php

namespace Tests\Feature\BrsaModules\Crm;

use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class CrmPagesTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('crm.dashboard'))->assertRedirect(route('login'));
        $this->get(route('crm.leads.index'))->assertRedirect(route('login'));
    }

    public function test_authorized_user_can_open_the_dashboard(): void
    {
        $user = $this->userWithModule('crm');

        $this->actingAs($user)->get(route('crm.dashboard'))->assertOk();
    }

    public function test_authorized_user_can_list_leads(): void
    {
        $user = $this->userWithModule('crm');

        $this->actingAs($user)->get(route('crm.leads.index'))->assertOk();
    }

    public function test_authorized_user_can_open_the_pipeline(): void
    {
        $user = $this->userWithModule('crm');

        $this->actingAs($user)->get(route('crm.pipeline.index'))->assertOk();
    }

    public function test_authorized_user_can_open_opportunities_and_activities(): void
    {
        $user = $this->userWithModule('crm');

        $this->actingAs($user)->get(route('crm.opportunities.index'))->assertOk();
        $this->actingAs($user)->get(route('crm.activities.index'))->assertOk();
    }

    public function test_authorized_user_can_open_reports_and_settings(): void
    {
        $user = $this->userWithModule('crm');

        $this->actingAs($user)->get(route('crm.reports.index'))->assertOk();
        $this->actingAs($user)->get(route('crm.settings.index'))->assertOk();
    }

    public function test_authorized_user_can_open_lead_creation_form(): void
    {
        $user = $this->userWithModule('crm');

        $this->actingAs($user)->get(route('crm.leads.create'))->assertOk();
        $this->actingAs($user)->get(route('crm.opportunities.create'))->assertOk();
    }
}

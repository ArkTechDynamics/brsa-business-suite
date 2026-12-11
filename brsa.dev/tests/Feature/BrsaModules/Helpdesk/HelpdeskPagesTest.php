<?php

namespace Tests\Feature\BrsaModules\Helpdesk;

use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class HelpdeskPagesTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('helpdesk.dashboard'))->assertRedirect(route('login'));
        $this->get(route('helpdesk.tickets.index'))->assertRedirect(route('login'));
    }

    public function test_authorized_user_can_open_the_dashboard(): void
    {
        $user = $this->userWithModule('helpdesk');

        $this->actingAs($user)
            ->get(route('helpdesk.dashboard'))
            ->assertOk();
    }

    public function test_authorized_user_can_list_tickets(): void
    {
        $user = $this->userWithModule('helpdesk');

        $this->actingAs($user)
            ->get(route('helpdesk.tickets.index'))
            ->assertOk()
            ->assertSee(__('Tickets'), false);
    }

    public function test_authorized_user_can_open_the_ticket_creation_form(): void
    {
        $user = $this->userWithModule('helpdesk');

        $this->actingAs($user)
            ->get(route('helpdesk.tickets.create'))
            ->assertOk();
    }

    public function test_authorized_user_can_open_sla_and_kb_pages(): void
    {
        $user = $this->userWithModule('helpdesk');

        $this->actingAs($user)->get(route('helpdesk.sla.index'))->assertOk();
        $this->actingAs($user)->get(route('helpdesk.kb.index'))->assertOk();
        $this->actingAs($user)->get(route('helpdesk.reports.index'))->assertOk();
    }

    public function test_authorized_user_can_open_settings(): void
    {
        $user = $this->userWithModule('helpdesk');

        $this->actingAs($user)
            ->get(route('helpdesk.settings.index'))
            ->assertOk();
    }
}

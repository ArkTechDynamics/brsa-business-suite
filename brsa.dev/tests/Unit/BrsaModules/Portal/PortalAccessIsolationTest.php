<?php

namespace Tests\Unit\BrsaModules\Portal;

require_once __DIR__ . '/PortalTestCase.php';

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Portal\Entities\PortalPaymentTransaction;

final class PortalAccessIsolationTest extends PortalTestCase
{
    use DatabaseTransactions;

    public function test_a_customer_with_a_linked_account_can_open_the_dashboard(): void
    {
        [$user] = $this->portalUser();

        $response = $this->actingAs($user)->get('/portal/dashboard');

        $response->assertOk();
        $response->assertSee('Tableau de bord');
    }

    public function test_a_user_without_a_customer_link_is_forbidden(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get('/portal/dashboard')->assertForbidden();
    }

    public function test_a_customer_cannot_open_another_customers_transit_dossier(): void
    {
        [$userA] = $this->portalUser();
        [, $customerB] = $this->portalUser();

        $class = '\\Modules\\Transit\\Entities\\TransitDossier';
        $dossier = $class::create([
            'reference_no' => 'TR-TEST-' . Str::upper(Str::random(8)),
            'customer_id' => $customerB->id,
            'type' => 'import',
            'status' => 'draft',
        ]);

        $this->actingAs($userA)
            ->get('/portal/transit/' . $dossier->id)
            ->assertNotFound();
    }

    public function test_a_customer_cannot_open_another_customers_payment_status(): void
    {
        [$userA] = $this->portalUser();
        [, $customerB] = $this->portalUser();

        $transaction = PortalPaymentTransaction::create([
            'reference' => 'PTL-TEST-' . Str::upper(Str::random(8)),
            'provider' => 'wave',
            'customer_id' => $customerB->id,
            'amount' => 1000,
            'currency' => 'XOF',
            'status' => 'pending',
        ]);

        $this->actingAs($userA)
            ->get('/portal/pay/return/' . $transaction->reference)
            ->assertNotFound();
    }

    /** @return array{0: User, 1: Customer} */
    private function portalUser(): array
    {
        $user = $this->user();
        $customer = Customer::create([
            'customer_group_id' => 1,
            'user_id' => $user->id,
            'name' => 'Client ' . Str::random(6),
            'company_name' => 'Société test',
            'email' => Str::random(8) . '@example.test',
            'phone_number' => '770000000',
            'is_active' => true,
            'opening_balance' => 0,
        ]);

        return [$user, $customer];
    }

    private function user(): User
    {
        return User::create([
            'name' => 'Utilisateur ' . Str::random(6),
            'email' => Str::random(8) . '@example.test',
            'password' => bcrypt('secret'),
            'phone' => '770000000',
            'role_id' => 5,
            'is_active' => 1,
            'is_deleted' => 0,
        ]);
    }
}

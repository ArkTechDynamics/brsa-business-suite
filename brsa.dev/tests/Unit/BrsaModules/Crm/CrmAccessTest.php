<?php

namespace Tests\Unit\BrsaModules\Crm;

use App\Models\User;
use Modules\Crm\Support\CrmAccess;
use Tests\TestCase;

class CrmAccessTest extends TestCase
{
    public function test_no_user_has_no_access(): void
    {
        $this->assertFalse(CrmAccess::seesAll(null));
        $this->assertFalse(CrmAccess::isAdmin(null));
    }

    public function test_admin_role_sees_everything(): void
    {
        $user = new User();
        $user->role_id = 1;

        $this->assertTrue(CrmAccess::isAdmin($user));
        $this->assertTrue(CrmAccess::seesAll($user));
    }

    public function test_direction_role_sees_everything_without_being_admin(): void
    {
        $user = new User();
        $user->role_id = 2;

        $this->assertFalse(CrmAccess::isAdmin($user));
        $this->assertTrue(CrmAccess::seesAll($user));
    }

    public function test_commercial_role_only_sees_own_deals(): void
    {
        $user = new User();
        $user->role_id = 7;

        $this->assertFalse(CrmAccess::isAdmin($user));
        $this->assertFalse(CrmAccess::seesAll($user));
    }

    public function test_view_all_roles_is_configurable(): void
    {
        config(['crm.view_all_roles' => [7]]);

        $user = new User();
        $user->role_id = 7;

        $this->assertTrue(CrmAccess::seesAll($user));
        $this->assertFalse(CrmAccess::seesAll(tap(new User(), fn (User $u) => $u->role_id = 2)));
    }
}

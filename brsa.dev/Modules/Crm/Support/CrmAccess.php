<?php

namespace Modules\Crm\Support;

use App\Models\User;

final class CrmAccess
{
    /**
     * Rôles autorisés à consulter toutes les affaires CRM (R-CRM-10).
     */
    public static function seesAll(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $roles = (array) config('crm.view_all_roles', [1, 2]);

        return in_array((int) $user->role_id, array_map('intval', $roles), true);
    }

    public static function isAdmin(?User $user): bool
    {
        return $user && (int) $user->role_id === 1;
    }
}

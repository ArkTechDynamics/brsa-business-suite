<?php

namespace Modules\Crm\Entities\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Modules\Crm\Support\CrmAccess;

trait VisibleToOwner
{
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }
        if (CrmAccess::seesAll($user)) {
            return $query;
        }

        return $query->where($this->getTable() . '.owner_id', $user->id);
    }

    public function isVisibleTo(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return CrmAccess::seesAll($user) || (int) $this->owner_id === (int) $user->id;
    }
}

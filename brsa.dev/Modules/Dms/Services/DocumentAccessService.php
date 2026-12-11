<?php

namespace Modules\Dms\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Dms\Entities\Document;
use Modules\Dms\Enums\Confidentiality;
use Spatie\Permission\Models\Role;

class DocumentAccessService
{
    /**
     * Filtre une requête de liste pour ne montrer que les documents visibles
     * par l'utilisateur (R-GED-03 : les documents restreints restent cachés).
     */
    public function applyVisibility(Builder $query, User $user): Builder
    {
        if ($this->hasPermission($user, 'dms-settings-manage')) {
            return $query;
        }

        $roleIds = $this->roleIds($user);
        $canView = $this->hasPermission($user, 'dms-documents-view');

        return $query->where(function (Builder $q) use ($user, $roleIds, $canView) {
            $q->where('uploaded_by', $user->id)
                ->orWhere('created_by', $user->id);

            if ($canView) {
                $q->orWhereIn('confidentiality', [
                    Confidentiality::Public->value,
                    Confidentiality::Internal->value,
                ]);
            }

            if ($this->hasPermission($user, 'dms-documents-edit')) {
                $q->orWhere('confidentiality', Confidentiality::Confidential->value);
            }

            $q->orWhereExists(function ($sub) use ($user, $roleIds) {
                $sub->select(DB::raw('1'))
                    ->from('dms_document_shares')
                    ->whereColumn('dms_document_shares.document_id', 'dms_documents.id')
                    ->where('dms_document_shares.can_view', true)
                    ->where(function ($target) use ($user, $roleIds) {
                        $target->where(function ($u) use ($user) {
                            $u->where('shareable_type', User::class)
                                ->where('shareable_id', $user->id);
                        });
                        if ($roleIds !== []) {
                            $target->orWhere(function ($r) use ($roleIds) {
                                $r->where('shareable_type', Role::class)
                                    ->whereIn('shareable_id', $roleIds);
                            });
                        }
                    })
                    ->where(function ($expiry) {
                        $expiry->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    });
            });
        });
    }

    public function canView(User $user, Document $document): bool
    {
        if (! $this->hasPermission($user, 'module.dms.access')) {
            return false;
        }
        if ($this->isOwner($user, $document)) {
            return true;
        }
        if ($this->shareFlags($user, $document)['can_view']) {
            return true;
        }

        return match ((string) $document->confidentiality) {
            Confidentiality::Public->value, Confidentiality::Internal->value => $this->hasPermission($user, 'dms-documents-view'),
            Confidentiality::Confidential->value => $this->hasPermission($user, 'dms-documents-edit') || $this->hasPermission($user, 'dms-settings-manage'),
            Confidentiality::Restricted->value => $this->hasPermission($user, 'dms-settings-manage'),
            default => $this->hasPermission($user, 'dms-documents-view'),
        };
    }

    public function canDownload(User $user, Document $document): bool
    {
        if (! $this->canView($user, $document) || ! $this->hasPermission($user, 'dms-documents-download')) {
            return false;
        }

        if ($this->isOwner($user, $document)
            || $this->hasPermission($user, 'dms-documents-edit')
            || $this->hasPermission($user, 'dms-settings-manage')) {
            return true;
        }

        $share = $this->shareFlags($user, $document);

        return $share['can_view'] ? $share['can_download'] : true;
    }

    public function canEdit(User $user, Document $document): bool
    {
        if (! $this->canView($user, $document)
            || ! $this->hasPermission($user, 'dms-documents-edit')
            || $document->isArchived()) {
            return false;
        }

        if ($this->isOwner($user, $document) || $this->hasPermission($user, 'dms-settings-manage')) {
            return true;
        }

        $share = $this->shareFlags($user, $document);

        return $share['can_view'] ? $share['can_upload'] : true;
    }

    public function canDelete(User $user, Document $document): bool
    {
        return $this->canView($user, $document) && $this->hasPermission($user, 'dms-documents-delete');
    }

    public function canShare(User $user, Document $document): bool
    {
        return $this->canView($user, $document) && $this->hasPermission($user, 'dms-documents-share');
    }

    public function canArchive(User $user, Document $document): bool
    {
        return $this->canView($user, $document) && $this->hasPermission($user, 'dms-documents-archive');
    }

    public function canManageFolders(User $user): bool
    {
        return $this->hasPermission($user, 'module.dms.access') && $this->hasPermission($user, 'dms-folders-manage');
    }

    public function canManageTags(User $user): bool
    {
        return $this->hasPermission($user, 'module.dms.access') && $this->hasPermission($user, 'dms-tags-manage');
    }

    public function canViewAudit(User $user): bool
    {
        return $this->hasPermission($user, 'module.dms.access') && $this->hasPermission($user, 'dms-audit-view');
    }

    public function canManageSettings(User $user): bool
    {
        return $this->hasPermission($user, 'module.dms.access') && $this->hasPermission($user, 'dms-settings-manage');
    }

    public function isOwner(User $user, Document $document): bool
    {
        return (int) $document->uploaded_by === (int) $user->id
            || (int) $document->created_by === (int) $user->id;
    }

    /** @return array{can_view: bool, can_download: bool, can_upload: bool} */
    public function shareFlags(User $user, Document $document): array
    {
        $flags = ['can_view' => false, 'can_download' => false, 'can_upload' => false];
        $roleIds = $this->roleIds($user);

        $shares = $document->shares()
            ->where(function ($target) use ($user, $roleIds) {
                $target->where(function ($u) use ($user) {
                    $u->where('shareable_type', User::class)->where('shareable_id', $user->id);
                });
                if ($roleIds !== []) {
                    $target->orWhere(function ($r) use ($roleIds) {
                        $r->where('shareable_type', Role::class)->whereIn('shareable_id', $roleIds);
                    });
                }
            })
            ->where(function ($expiry) {
                $expiry->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->get();

        foreach ($shares as $share) {
            $flags['can_view'] = $flags['can_view'] || (bool) $share->can_view;
            $flags['can_download'] = $flags['can_download'] || (bool) $share->can_download;
            $flags['can_upload'] = $flags['can_upload'] || (bool) $share->can_upload;
        }

        return $flags;
    }

    /**
     * Même source de vérité que PermissionMiddleware : Spatie d'abord, puis
     * le pivot role_has_permissions sur role_id (les rôles historiques
     * n'alimentent pas toujours model_has_roles).
     */
    private function hasPermission(User $user, string $permission): bool
    {
        try {
            if ($user->can($permission)) {
                return true;
            }
        } catch (\Throwable $e) {
            // Permission pas encore migrée ou cache Spatie absent : le pivot
            // role_has_permissions ci-dessous reste la source de vérité.
        }

        if ($user->role_id === null) {
            return false;
        }

        return DB::table('permissions')
            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->where('role_has_permissions.role_id', $user->role_id)
            ->where('permissions.name', $permission)
            ->where(function ($query) {
                $query->where('permissions.guard_name', 'web')->orWhereNull('permissions.guard_name');
            })
            ->exists();
    }

    /** @return array<int, int> */
    private function roleIds(User $user): array
    {
        $ids = collect([$user->role_id ?? null]);
        if (method_exists($user, 'roles')) {
            $ids = $ids->merge($user->roles->pluck('id'));
        }

        return $ids->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
    }
}

<?php

namespace Modules\Dms\Policies;

use App\Models\User;
use Modules\Dms\Entities\Document;
use Modules\Dms\Services\DocumentAccessService;

class DocumentPolicy
{
    public function __construct(private DocumentAccessService $access)
    {
    }

    public function view(User $user, Document $document): bool
    {
        return $this->access->canView($user, $document);
    }

    public function download(User $user, Document $document): bool
    {
        return $this->access->canDownload($user, $document);
    }

    public function update(User $user, Document $document): bool
    {
        return $this->access->canEdit($user, $document);
    }

    public function delete(User $user, Document $document): bool
    {
        return $this->access->canDelete($user, $document);
    }

    public function share(User $user, Document $document): bool
    {
        return $this->access->canShare($user, $document);
    }

    public function archive(User $user, Document $document): bool
    {
        return $this->access->canArchive($user, $document);
    }
}

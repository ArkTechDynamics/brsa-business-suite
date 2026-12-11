<?php

namespace Modules\Dms\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Dms\Entities\Document;
use Modules\Dms\Entities\DocumentActivity;

class DocumentActivityLogger
{
    public function log(Document $document, string $action, array $metadata = [], ?Model $actor = null): DocumentActivity
    {
        $actor ??= auth()->user();
        $request = app()->bound('request') ? request() : null;

        return $document->activities()->create([
            'actor_type' => $actor?->getMorphClass(),
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'metadata' => $metadata ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 255, '') : null,
            'created_at' => now(),
        ]);
    }
}

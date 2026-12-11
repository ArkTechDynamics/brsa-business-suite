<?php

namespace Modules\Dms\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\Dms\Enums\ActivityAction;

class DocumentActivity extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'dms_document_activities';

    protected $fillable = [
        'document_id', 'actor_type', 'actor_id', 'action', 'metadata',
        'ip_address', 'user_agent', 'created_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class, 'document_id')->withTrashed();
    }

    public function actor()
    {
        return $this->morphTo('actor', 'actor_type', 'actor_id');
    }

    public function actionLabel(): string
    {
        return ActivityAction::tryFrom((string) $this->action)?->label() ?? (string) $this->action;
    }

    public function actionColor(): string
    {
        return ActivityAction::tryFrom((string) $this->action)?->color() ?? 'light';
    }
}

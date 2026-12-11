<?php

namespace Modules\Dms\Entities;

use Illuminate\Database\Eloquent\Model;

class DocumentShare extends Model
{
    protected $table = 'dms_document_shares';

    protected $fillable = [
        'document_id', 'shareable_type', 'shareable_id', 'can_view', 'can_download',
        'can_upload', 'expires_at', 'access_token', 'token_expires_at', 'created_by',
    ];

    protected $casts = [
        'can_view' => 'bool',
        'can_download' => 'bool',
        'can_upload' => 'bool',
        'shareable_id' => 'integer',
        'expires_at' => 'datetime',
        'token_expires_at' => 'datetime',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function shareable()
    {
        return $this->morphTo('shareable', 'shareable_type', 'shareable_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function targetLabel(): string
    {
        $target = $this->shareable;
        if (! $target) {
            return class_basename($this->shareable_type) . ' #' . $this->shareable_id;
        }

        foreach (['name', 'company_name', 'title'] as $attribute) {
            if (! empty($target->{$attribute})) {
                return (string) $target->{$attribute};
            }
        }

        return class_basename($this->shareable_type) . ' #' . $this->shareable_id;
    }
}

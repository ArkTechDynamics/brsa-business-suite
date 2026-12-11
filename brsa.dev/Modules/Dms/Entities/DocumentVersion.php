<?php

namespace Modules\Dms\Entities;

use Illuminate\Database\Eloquent\Model;

class DocumentVersion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'dms_document_versions';

    protected $fillable = [
        'document_id', 'version', 'disk', 'path', 'original_name', 'mime_type',
        'size_bytes', 'sha256', 'change_note', 'uploaded_by', 'created_at',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'version' => 'integer',
        'created_at' => 'datetime',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function uploader()
    {
        return $this->belongsTo(\App\Models\User::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        $bytes = (int) $this->size_bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', ' ') . ' Mo';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', ' ') . ' Ko';
        }

        return $bytes . ' o';
    }
}

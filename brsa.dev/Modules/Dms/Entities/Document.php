<?php

namespace Modules\Dms\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Modules\Dms\Enums\Confidentiality;
use Modules\Dms\Enums\DocumentStatus;
use Modules\Dms\Services\OcrService;

class Document extends Model
{
    use SoftDeletes;

    protected $table = 'dms_documents';

    protected $fillable = [
        'uuid', 'folder_id', 'title', 'description', 'document_type', 'disk', 'path',
        'original_name', 'mime_type', 'extension', 'size_bytes', 'sha256', 'version',
        'confidentiality', 'status', 'expires_at', 'retention_until', 'metadata',
        'ocr_text', 'ocr_status',
        'uploaded_by', 'created_by',
    ];

    protected $casts = [
        'metadata' => 'array',
        'expires_at' => 'date',
        'retention_until' => 'date',
        'size_bytes' => 'integer',
        'version' => 'integer',
        'ocr_text' => 'string',
        'ocr_status' => 'string',
        'deleted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Document $document) {
            $document->uuid ??= (string) Str::uuid();
        });
    }

    public function folder()
    {
        return $this->belongsTo(DocumentFolder::class, 'folder_id');
    }

    public function uploader()
    {
        return $this->belongsTo(\App\Models\User::class, 'uploaded_by');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function versions()
    {
        return $this->hasMany(DocumentVersion::class, 'document_id');
    }

    public function links()
    {
        return $this->hasMany(DocumentLink::class, 'document_id');
    }

    public function shares()
    {
        return $this->hasMany(DocumentShare::class, 'document_id');
    }

    public function tags()
    {
        return $this->belongsToMany(DocumentTag::class, 'dms_document_tag', 'document_id', 'tag_id');
    }

    public function activities()
    {
        return $this->hasMany(DocumentActivity::class, 'document_id');
    }

    public function confidentialityEnum(): Confidentiality
    {
        return Confidentiality::tryFrom((string) $this->confidentiality) ?? Confidentiality::Internal;
    }

    public function statusEnum(): DocumentStatus
    {
        return DocumentStatus::tryFrom((string) $this->status) ?? DocumentStatus::Active;
    }

    public function isArchived(): bool
    {
        return $this->status === DocumentStatus::Archived->value;
    }

    public function isExpired(): bool
    {
        return $this->status === DocumentStatus::Expired->value
            || ($this->expires_at !== null && $this->expires_at->isPast() && $this->status === DocumentStatus::Active->value);
    }

    public function latestVersion(): ?DocumentVersion
    {
        return $this->versions()->orderByDesc('version')->first();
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

    public function typeLabel(): string
    {
        return config('dms.document_types.' . $this->document_type, $this->document_type ?: '—');
    }

    public function hasOcrText(): bool
    {
        return filled($this->ocr_text);
    }

    public function ocrStatusLabel(): string
    {
        return match ((string) $this->ocr_status) {
            OcrService::STATUS_DONE => __('OCR terminé'),
            OcrService::STATUS_FAILED => __('OCR en échec'),
            OcrService::STATUS_UNSUPPORTED => __('OCR non pris en charge'),
            default => __('OCR en attente'),
        };
    }

    public function ocrStatusColor(): string
    {
        return match ((string) $this->ocr_status) {
            OcrService::STATUS_DONE => 'success',
            OcrService::STATUS_FAILED => 'danger',
            OcrService::STATUS_UNSUPPORTED => 'secondary',
            default => 'warning',
        };
    }
}

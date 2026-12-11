<?php

namespace Modules\Dms\Entities;

use Illuminate\Database\Eloquent\Model;

class DocumentLink extends Model
{
    protected $table = 'dms_document_links';

    protected $fillable = [
        'document_id', 'linkable_type', 'linkable_id', 'link_role', 'created_by',
    ];

    protected $casts = [
        'linkable_id' => 'integer',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function linkable()
    {
        return $this->morphTo('linkable', 'linkable_type', 'linkable_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function roleLabel(): string
    {
        return config('dms.link_roles.' . $this->link_role, $this->link_role ?: '—');
    }

    public function targetLabel(): string
    {
        $target = $this->linkable;
        if (! $target) {
            return class_basename($this->linkable_type) . ' #' . $this->linkable_id;
        }

        foreach (['title', 'reference_no', 'name', 'company_name', 'invoice_no'] as $attribute) {
            if (! empty($target->{$attribute})) {
                return (string) $target->{$attribute};
            }
        }

        return class_basename($this->linkable_type) . ' #' . $this->linkable_id;
    }
}

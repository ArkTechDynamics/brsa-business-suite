<?php

namespace Modules\Dms\Entities;

use Illuminate\Database\Eloquent\Model;

class DocumentTag extends Model
{
    protected $table = 'dms_tags';

    protected $fillable = ['name', 'color'];

    public function documents()
    {
        return $this->belongsToMany(Document::class, 'dms_document_tag', 'tag_id', 'document_id');
    }
}

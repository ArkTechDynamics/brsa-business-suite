<?php

namespace Modules\Helpdesk\Entities;

use Illuminate\Database\Eloquent\Model;

class KbCategory extends Model
{
    protected $table = 'helpdesk_kb_categories';

    protected $fillable = [
        'parent_id', 'name', 'slug', 'description', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'bool',
        'sort_order' => 'integer',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function articles()
    {
        return $this->hasMany(KbArticle::class, 'category_id');
    }
}

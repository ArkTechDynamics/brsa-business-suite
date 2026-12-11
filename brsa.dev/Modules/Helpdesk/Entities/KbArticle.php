<?php

namespace Modules\Helpdesk\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Helpdesk\Enums\KbArticleStatus;
use Modules\Helpdesk\Enums\KbArticleVisibility;

class KbArticle extends Model
{
    use SoftDeletes;

    protected $table = 'helpdesk_kb_articles';

    protected $fillable = [
        'category_id', 'title', 'slug', 'excerpt', 'content', 'status', 'visibility',
        'views', 'author_id', 'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'views' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(KbCategory::class, 'category_id');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', KbArticleStatus::PUBLISHED->value);
    }

    /**
     * Articles exposables sur le portail (phase 2) : publiés et visibles
     * portail/public. Règle R-HD-09.
     */
    public function scopePortalVisible($query)
    {
        return $query->published()->whereIn('visibility', [
            KbArticleVisibility::PORTAL->value,
            KbArticleVisibility::PUBLIC->value,
        ]);
    }

    public function statusEnum(): KbArticleStatus
    {
        return KbArticleStatus::tryFrom((string) $this->status) ?? KbArticleStatus::DRAFT;
    }

    public function visibilityEnum(): KbArticleVisibility
    {
        return KbArticleVisibility::tryFrom((string) $this->visibility) ?? KbArticleVisibility::INTERNAL;
    }
}

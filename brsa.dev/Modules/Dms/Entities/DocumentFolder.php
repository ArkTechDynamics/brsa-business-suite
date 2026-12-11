<?php

namespace Modules\Dms\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DocumentFolder extends Model
{
    protected $table = 'dms_folders';

    protected $fillable = [
        'parent_id', 'name', 'path', 'description', 'module_context', 'is_system', 'created_by',
    ];

    protected $casts = [
        'is_system' => 'bool',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function childrenRecursive()
    {
        return $this->children()->withCount('documents')->with('childrenRecursive');
    }

    public function documents()
    {
        return $this->hasMany(Document::class, 'folder_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /** @return array<int, DocumentFolder> */
    public function ancestors(): array
    {
        $ancestors = [];
        $parent = $this->parent;
        $guard = 0;
        while ($parent && $guard < 50) {
            array_unshift($ancestors, $parent);
            $parent = $parent->parent;
            $guard++;
        }

        return $ancestors;
    }

    public function breadcrumbLabel(): string
    {
        $names = array_map(fn (self $folder) => $folder->name, $this->ancestors());
        $names[] = $this->name;

        return implode(' / ', $names);
    }

    /** @return array<int, int> */
    public function descendantIds(): array
    {
        $ids = [];
        foreach ($this->children()->get() as $child) {
            $ids[] = (int) $child->id;
            $ids = array_merge($ids, $child->descendantIds());
        }

        return $ids;
    }

    /**
     * Recalcule le chemin matérialisé du dossier et de toute sa descendance.
     */
    public function refreshPath(bool $cascade = true): void
    {
        $parent = $this->parent()->first();
        $base = $parent ? rtrim($parent->path, '/') . '/' : '/';
        $segment = Str::slug($this->name);
        if ($segment === '') {
            $segment = 'folder-' . $this->id;
        }
        $newPath = $base . $segment . '/';
        $changed = $this->path !== $newPath;

        $this->path = $newPath;
        $this->saveQuietly();

        if ($changed && $cascade) {
            foreach ($this->children()->get() as $child) {
                $child->refreshPath(true);
            }
        }
    }
}

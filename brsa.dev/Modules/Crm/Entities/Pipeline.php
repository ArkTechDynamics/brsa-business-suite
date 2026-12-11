<?php

namespace Modules\Crm\Entities;

use Illuminate\Database\Eloquent\Model;

class Pipeline extends Model
{
    protected $table = 'crm_pipelines';

    protected $fillable = ['name', 'is_default', 'is_active', 'sort_order'];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function stages()
    {
        return $this->hasMany(Stage::class, 'pipeline_id')->orderBy('sort_order');
    }

    public function opportunities()
    {
        return $this->hasMany(Opportunity::class, 'pipeline_id');
    }
}

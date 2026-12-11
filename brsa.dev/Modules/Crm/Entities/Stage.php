<?php

namespace Modules\Crm\Entities;

use Illuminate\Database\Eloquent\Model;

class Stage extends Model
{
    protected $table = 'crm_stages';

    protected $fillable = [
        'pipeline_id', 'name', 'probability', 'type', 'color', 'sort_order', 'rotting_days', 'is_active',
    ];

    protected $casts = [
        'probability' => 'integer',
        'sort_order' => 'integer',
        'rotting_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function pipeline()
    {
        return $this->belongsTo(Pipeline::class, 'pipeline_id');
    }

    public function opportunities()
    {
        return $this->hasMany(Opportunity::class, 'stage_id');
    }

    public function typeLabel(): string
    {
        return \Modules\Crm\Enums\StageType::tryFrom($this->type)?->label() ?? $this->type;
    }
}

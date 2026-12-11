<?php

namespace Modules\Crm\Entities;

use Illuminate\Database\Eloquent\Model;

class Source extends Model
{
    protected $table = 'crm_sources';

    protected $fillable = ['name', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function leads()
    {
        return $this->hasMany(Lead::class, 'source_id');
    }

    public function opportunities()
    {
        return $this->hasMany(Opportunity::class, 'source_id');
    }
}

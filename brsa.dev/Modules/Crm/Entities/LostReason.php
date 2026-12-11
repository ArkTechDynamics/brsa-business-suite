<?php

namespace Modules\Crm\Entities;

use Illuminate\Database\Eloquent\Model;

class LostReason extends Model
{
    protected $table = 'crm_lost_reasons';

    protected $fillable = ['name', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function opportunities()
    {
        return $this->hasMany(Opportunity::class, 'lost_reason_id');
    }
}

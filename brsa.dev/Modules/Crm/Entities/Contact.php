<?php

namespace Modules\Crm\Entities;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $table = 'crm_contacts';

    protected $fillable = [
        'contactable_type', 'contactable_id', 'name', 'job_title', 'email', 'phone', 'is_primary',
    ];

    protected $casts = ['is_primary' => 'boolean'];

    public function contactable()
    {
        return $this->morphTo();
    }
}

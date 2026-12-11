<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'realestate_settings';

    protected $fillable = ['key', 'value'];
}

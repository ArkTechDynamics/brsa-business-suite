<?php

namespace App\Tenancy\Models;

class CentralSetting extends CentralModel
{
    protected $table = 'central_settings';

    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'array'];
}

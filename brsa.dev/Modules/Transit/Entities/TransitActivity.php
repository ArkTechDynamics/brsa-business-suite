<?php

namespace Modules\Transit\Entities;

use Illuminate\Database\Eloquent\Model;

class TransitActivity extends Model
{
    protected $table = 'transit_activities';

    protected $fillable = ['dossier_id', 'user_id', 'action', 'description', 'meta'];

    protected $casts = ['meta' => 'array'];

    public function dossier()
    {
        return $this->belongsTo(TransitDossier::class, 'dossier_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}

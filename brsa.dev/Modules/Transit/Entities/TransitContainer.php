<?php

namespace Modules\Transit\Entities;

use Illuminate\Database\Eloquent\Model;

class TransitContainer extends Model
{
    protected $table = 'transit_containers';

    protected $fillable = ['dossier_id', 'container_no', 'size', 'seal_no', 'weight', 'status'];

    public function dossier()
    {
        return $this->belongsTo(TransitDossier::class, 'dossier_id');
    }
}

<?php

namespace Modules\Transit\Entities;

use Illuminate\Database\Eloquent\Model;

class TransitDocument extends Model
{
    protected $table = 'transit_documents';

    protected $fillable = ['dossier_id', 'type', 'name', 'file_path', 'uploaded_by'];

    public function dossier()
    {
        return $this->belongsTo(TransitDossier::class, 'dossier_id');
    }

    public function uploader()
    {
        return $this->belongsTo(\App\Models\User::class, 'uploaded_by');
    }

    public function typeLabel(): string
    {
        return config('transit.document_types.' . $this->type, $this->type);
    }
}

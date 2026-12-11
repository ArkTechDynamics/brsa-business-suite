<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\RealEstate\Enums\PropertyStatus;

class Property extends Model
{
    use SoftDeletes;

    protected $table = 'realestate_properties';

    protected $fillable = [
        'code', 'name', 'owner_id', 'property_type', 'address', 'city', 'district',
        'country_id', 'latitude', 'longitude', 'description', 'year_built', 'total_units',
        'cover_document_id', 'sale_price', 'is_published', 'published_at', 'status', 'created_by',
    ];

    protected $casts = [
        'is_published' => 'bool',
        'published_at' => 'datetime',
        'sale_price' => 'decimal:4',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function owner()
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function country()
    {
        return $this->belongsTo(\App\Models\Country::class, 'country_id');
    }

    public function units()
    {
        return $this->hasMany(Unit::class, 'property_id');
    }

    public function mandates()
    {
        return $this->hasMany(Mandate::class, 'property_id');
    }

    public function statusEnum(): PropertyStatus
    {
        return PropertyStatus::tryFrom($this->status) ?? PropertyStatus::Draft;
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    public function typeLabel(): string
    {
        return config('realestate.property_types.' . $this->property_type, $this->property_type);
    }
}

<?php

namespace Modules\Construction\Entities;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ConstructionSiteCost extends Model
{
    protected $table = 'construction_site_costs';

    protected $fillable = [
        'site_id', 'cost_date', 'cost_type', 'source_type', 'source_id', 'label',
        'amount', 'supplier_id', 'notes', 'created_by',
    ];

    protected $casts = [
        'cost_date' => 'date',
        'amount' => 'float',
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function costTypeLabel(): string
    {
        return config('construction.cost_types.' . $this->cost_type, $this->cost_type);
    }

    public function sourceTypeLabel(): string
    {
        return config('construction.cost_source_types.' . $this->source_type, $this->source_type);
    }
}

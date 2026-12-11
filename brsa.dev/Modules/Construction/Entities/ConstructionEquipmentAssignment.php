<?php

namespace Modules\Construction\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ConstructionEquipmentAssignment extends Model
{
    protected $table = 'construction_equipment_assignments';

    protected $fillable = [
        'site_id', 'asset_id', 'assigned_from', 'assigned_until', 'operator_id',
        'hourly_rate', 'hours_used', 'total_cost', 'status', 'notes',
    ];

    protected $casts = [
        'assigned_from' => 'date',
        'assigned_until' => 'date',
        'hourly_rate' => 'float',
        'hours_used' => 'float',
        'total_cost' => 'float',
    ];

    public function site()
    {
        return $this->belongsTo(ConstructionSite::class, 'site_id');
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function asset()
    {
        return $this->belongsTo(\Modules\Asset\Entities\Asset::class, 'asset_id');
    }

    public function recalculate(): void
    {
        $this->total_cost = round((float) $this->hours_used * (float) $this->hourly_rate, 4);
        $this->save();
    }
}

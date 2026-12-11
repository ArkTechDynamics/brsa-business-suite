<?php

namespace Modules\Helpdesk\Entities;

use Illuminate\Database\Eloquent\Model;

class SlaPolicy extends Model
{
    protected $table = 'helpdesk_sla_policies';

    protected $fillable = [
        'name', 'description', 'first_response_minutes', 'resolution_minutes',
        'business_hours', 'is_active', 'is_default',
    ];

    protected $casts = [
        'first_response_minutes' => 'integer',
        'resolution_minutes' => 'integer',
        'business_hours' => 'array',
        'is_active' => 'bool',
        'is_default' => 'bool',
    ];

    public function categories()
    {
        return $this->hasMany(TicketCategory::class, 'sla_policy_id');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'sla_policy_id');
    }

    public function hasBusinessHours(): bool
    {
        return !empty($this->business_hours['days'])
            && !empty($this->business_hours['start'])
            && !empty($this->business_hours['end']);
    }
}

<?php

namespace Modules\Helpdesk\Entities;

use Illuminate\Database\Eloquent\Model;

class TicketCategory extends Model
{
    protected $table = 'helpdesk_ticket_categories';

    protected $fillable = [
        'parent_id', 'name', 'slug', 'description', 'sla_policy_id', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'bool',
        'sort_order' => 'integer',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function slaPolicy()
    {
        return $this->belongsTo(SlaPolicy::class, 'sla_policy_id');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'category_id');
    }

    public function fullName(): string
    {
        return $this->parent ? $this->parent->name . ' / ' . $this->name : $this->name;
    }
}

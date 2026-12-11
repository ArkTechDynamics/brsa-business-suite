<?php

namespace Modules\RealEstate\Entities;

use Illuminate\Database\Eloquent\Model;

class Reminder extends Model
{
    protected $table = 'realestate_reminders';

    protected $fillable = [
        'rent_invoice_id', 'level', 'channel', 'sent_at', 'status', 'notes', 'created_by',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo(RentInvoice::class, 'rent_invoice_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function levelLabel(): string
    {
        return config('realestate.reminder_levels.' . $this->level, 'Niveau ' . $this->level);
    }

    public function channelLabel(): string
    {
        return config('realestate.reminder_channels.' . $this->channel, $this->channel);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'planned' => 'Planifiée',
            'sent' => 'Envoyée',
            'failed' => 'Échec',
            'acknowledged' => 'Accusée',
            default => $this->status,
        };
    }
}

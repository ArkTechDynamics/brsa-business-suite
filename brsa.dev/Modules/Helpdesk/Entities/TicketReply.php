<?php

namespace Modules\Helpdesk\Entities;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TicketReply extends Model
{
    protected $table = 'helpdesk_ticket_replies';

    protected $fillable = [
        'ticket_id', 'author_type', 'author_id', 'body', 'is_internal_note',
    ];

    protected $casts = [
        'is_internal_note' => 'bool',
    ];

    public function ticket()
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    public function attachments()
    {
        return $this->hasMany(TicketAttachment::class, 'ticket_reply_id')->latest('id');
    }

    public function authorName(): string
    {
        return match ($this->author_type) {
            'user' => User::whereKey($this->author_id)->value('name') ?: __('Agent'),
            'customer' => Customer::whereKey($this->author_id)->value('name') ?: __('Client'),
            default => __('Système'),
        };
    }

    public function authorBadge(): string
    {
        return match ($this->author_type) {
            'user' => 'primary',
            'customer' => 'info',
            default => 'secondary',
        };
    }
}

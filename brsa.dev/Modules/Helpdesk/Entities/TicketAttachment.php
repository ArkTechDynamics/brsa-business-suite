<?php

namespace Modules\Helpdesk\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TicketAttachment extends Model
{
    protected $table = 'helpdesk_ticket_attachments';

    protected $fillable = [
        'ticket_id', 'ticket_reply_id', 'file_name', 'file_path', 'mime_type', 'file_size', 'uploaded_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function ticket()
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    public function reply()
    {
        return $this->belongsTo(TicketReply::class, 'ticket_reply_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        $size = (int) $this->file_size;
        if ($size < 1024) {
            return $size . ' o';
        }
        if ($size < 1048576) {
            return round($size / 1024, 1) . ' Ko';
        }

        return round($size / 1048576, 1) . ' Mo';
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }
}

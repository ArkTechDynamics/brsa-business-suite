<?php

namespace Modules\Helpdesk\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Helpdesk\Entities\KbArticle;
use Modules\Helpdesk\Entities\SlaPolicy;
use Modules\Helpdesk\Entities\Ticket;
use Modules\Helpdesk\Entities\TicketCategory;
use Modules\Helpdesk\Services\SlaService;

class SettingsController extends Controller
{
    public function index(SlaService $sla)
    {
        $counts = [
            'tickets' => Ticket::count(),
            'open_tickets' => Ticket::open()->count(),
            'categories' => TicketCategory::count(),
            'sla_policies' => SlaPolicy::count(),
            'kb_articles' => KbArticle::count(),
        ];

        $defaults = [
            'first_response_minutes' => (int) config('helpdesk.sla.default_first_response_minutes', 240),
            'resolution_minutes' => (int) config('helpdesk.sla.default_resolution_minutes', 2880),
            'alert_percent' => (int) config('helpdesk.sla.alert_percent', 80),
            'auto_close_hours' => (int) config('helpdesk.sla.auto_close_hours', 72),
            'reopen_days' => (int) config('helpdesk.sla.reopen_days', 7),
            'pause_statuses' => (array) config('helpdesk.sla.pause_statuses', []),
        ];

        $businessHours = $sla->businessHoursSummary(config('helpdesk.sla.business_hours', []));
        $attachmentMaxKb = (int) config('helpdesk.attachments.max_kb', 10240);

        return view('helpdesk::backend.settings.index', compact('counts', 'defaults', 'businessHours', 'attachmentMaxKb'));
    }
}

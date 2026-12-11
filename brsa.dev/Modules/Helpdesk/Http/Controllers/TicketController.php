<?php

namespace Modules\Helpdesk\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\Request;
use Modules\Helpdesk\Entities\SlaPolicy;
use Modules\Helpdesk\Entities\Ticket;
use Modules\Helpdesk\Entities\TicketAttachment;
use Modules\Helpdesk\Entities\TicketCategory;
use Modules\Helpdesk\Enums\TicketPriority;
use Modules\Helpdesk\Enums\TicketSource;
use Modules\Helpdesk\Enums\TicketStatus;
use Modules\Helpdesk\Http\Requests\StoreTicketReplyRequest;
use Modules\Helpdesk\Http\Requests\StoreTicketRequest;
use Modules\Helpdesk\Http\Requests\UpdateTicketRequest;
use Modules\Helpdesk\Services\TicketService;
use Modules\Project\Entities\Project;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets)
    {
    }

    public function index(Request $request)
    {
        $closed = [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value];
        $query = Ticket::with(['category', 'assignee', 'customer'])->latest('id');

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('code', 'like', "%{$q}%")
                    ->orWhere('subject', 'like', "%{$q}%")
                    ->orWhere('contact_name', 'like', "%{$q}%")
                    ->orWhere('contact_email', 'like', "%{$q}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('assigned_to')) {
            if ($request->assigned_to === 'unassigned') {
                $query->whereNull('assigned_to');
            } else {
                $query->where('assigned_to', $request->assigned_to);
            }
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->boolean('mine')) {
            $query->where('assigned_to', auth()->id());
        }
        if ($request->filled('sla')) {
            match ($request->sla) {
                'first_response_overdue' => $query->overdueFirstResponse(),
                'resolution_overdue' => $query->overdueResolution(),
                'at_risk' => $query->slaAtRisk(24),
                'on_track' => $query->whereNotIn('status', $closed)
                    ->whereNotNull('resolution_due_at')
                    ->whereNull('resolved_at')
                    ->where('resolution_due_at', '>', now()),
                default => null,
            };
        }

        $tickets = $query->paginate(20)->withQueryString();
        $users = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $categories = TicketCategory::orderBy('name')->get(['id', 'name']);
        $statuses = TicketStatus::options();
        $priorities = TicketPriority::options();

        return view('helpdesk::backend.tickets.index', compact('tickets', 'users', 'categories', 'statuses', 'priorities'));
    }

    public function create()
    {
        $customers = Customer::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'company_name']);
        $users = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $categories = TicketCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $slaPolicies = SlaPolicy::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(['id', 'name']);
        $priorities = TicketPriority::options();
        $sources = TicketSource::options();
        $projects = Project::orderBy('title')->limit(200)->get(['id', 'title']);
        $sales = Sale::latest('id')->limit(200)->get(['id', 'reference_no']);

        return view('helpdesk::backend.tickets.create', compact(
            'customers', 'users', 'categories', 'slaPolicies', 'priorities', 'sources', 'projects', 'sales'
        ));
    }

    public function store(StoreTicketRequest $request)
    {
        $data = $request->validated();
        $files = $request->file('attachments', []);
        unset($data['attachments']);

        if (!empty($data['customer_id'])) {
            $data['requester_type'] = Customer::class;
            $data['requester_id'] = $data['customer_id'];
        } else {
            $data['requester_type'] = User::class;
            $data['requester_id'] = $request->user()->id;
        }

        $ticket = $this->tickets->create($data, $request->user());

        foreach ($files as $file) {
            $this->tickets->attach($ticket, $file, null, $request->user());
        }

        return redirect()->route('helpdesk.tickets.show', $ticket)
            ->with('message', __('Ticket :code créé avec succès.', ['code' => $ticket->code]));
    }

    public function show(Ticket $ticket)
    {
        $ticket->load([
            'category', 'slaPolicy', 'assignee', 'customer', 'project', 'sale', 'creator',
            'attachments.uploader', 'replies.attachments',
        ]);

        $users = User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']);
        $categories = TicketCategory::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $priorities = TicketPriority::options();
        $allowedStatuses = [];
        foreach ($ticket->statusEnum()->allowedTransitions() as $status) {
            $allowedStatuses[$status->value] = $status->label();
        }

        $activities = $ticket->activities()->limit(60)->get();
        $customers = Customer::where('is_active', 1)->orderBy('name')->limit(500)->get(['id', 'name', 'company_name']);
        $projects = Project::orderBy('title')->limit(200)->get(['id', 'title']);
        $sales = Sale::latest('id')->limit(200)->get(['id', 'reference_no']);

        return view('helpdesk::backend.tickets.show', compact(
            'ticket', 'users', 'categories', 'priorities', 'allowedStatuses', 'activities', 'customers', 'projects', 'sales'
        ));
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket)
    {
        $data = $request->validated();

        if (array_key_exists('customer_id', $data)) {
            if (!empty($data['customer_id'])) {
                $data['requester_type'] = Customer::class;
                $data['requester_id'] = $data['customer_id'];
            } else {
                $data['requester_type'] = User::class;
                $data['requester_id'] = $request->user()->id;
            }
        }

        $this->tickets->update($ticket, $data, $request->user());

        return back()->with('message', __('Ticket mis à jour.'));
    }

    public function destroy(Request $request, Ticket $ticket)
    {
        $this->tickets->delete($ticket, $request->user());

        return redirect()->route('helpdesk.tickets.index')
            ->with('message', __('Ticket supprimé.'));
    }

    public function reply(StoreTicketReplyRequest $request, Ticket $ticket)
    {
        $this->tickets->reply(
            $ticket,
            $request->validated(),
            $request->user(),
            false,
            $request->file('attachments', [])
        );

        return back()->with('message', __('Réponse envoyée.'));
    }

    public function note(StoreTicketReplyRequest $request, Ticket $ticket)
    {
        $this->tickets->reply(
            $ticket,
            $request->validated(),
            $request->user(),
            true,
            $request->file('attachments', [])
        );

        return back()->with('message', __('Note interne ajoutée.'));
    }

    public function assign(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $this->tickets->assign($ticket, $data['assigned_to'] ?? null, $request->user());

        return back()->with('message', __('Assignation mise à jour.'));
    }

    public function status(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'max:30'],
        ]);

        $this->tickets->changeStatus($ticket, $data['status'], $request->user());

        return back()->with('message', __('Statut mis à jour.'));
    }

    public function resolve(Request $request, Ticket $ticket)
    {
        $this->tickets->resolve($ticket, $request->user());

        return back()->with('message', __('Ticket marqué comme résolu.'));
    }

    public function close(Request $request, Ticket $ticket)
    {
        $this->tickets->close($ticket, $request->user());

        return back()->with('message', __('Ticket clôturé.'));
    }

    public function reopen(Request $request, Ticket $ticket)
    {
        $this->tickets->reopen($ticket, $request->user());

        return back()->with('message', __('Ticket réouvert.'));
    }

    public function attachmentsStore(Request $request, Ticket $ticket)
    {
        $request->validate([
            'attachments' => ['required', 'array'],
            'attachments.*' => [
                'file',
                'max:' . (int) config('helpdesk.attachments.max_kb', 10240),
                'mimes:' . implode(',', (array) config('helpdesk.attachments.mimes', [])),
            ],
        ]);

        foreach ($request->file('attachments', []) as $file) {
            $this->tickets->attach($ticket, $file, null, $request->user());
        }

        return back()->with('message', __('Pièces jointes ajoutées.'));
    }

    public function attachmentsDownload(Ticket $ticket, TicketAttachment $attachment)
    {
        abort_unless((int) $attachment->ticket_id === (int) $ticket->id, 404);

        $path = public_path($attachment->file_path);
        abort_unless(is_file($path), 404);

        return response()->download($path, $attachment->file_name);
    }

    public function attachmentsDestroy(Ticket $ticket, TicketAttachment $attachment)
    {
        abort_unless((int) $attachment->ticket_id === (int) $ticket->id, 404);

        $this->tickets->deleteAttachment($attachment);

        return back()->with('message', __('Pièce jointe supprimée.'));
    }
}

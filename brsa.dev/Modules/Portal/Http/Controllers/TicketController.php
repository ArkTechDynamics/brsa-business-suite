<?php

namespace Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Portal\Http\Requests\ReplyTicketRequest;
use Modules\Portal\Http\Requests\StoreTicketRequest;
use Modules\Portal\Services\PortalContext;
use Modules\Portal\Services\PortalTicketService;

class TicketController extends Controller
{
    public function index(PortalContext $context, PortalTicketService $tickets)
    {
        $customer = $context->customerOrFail();
        $available = $tickets->available();

        return view('portal::portal.tickets.index', [
            'customer' => $customer,
            'available' => $available,
            'tickets' => $available
                ? $tickets->paginate($customer, (int) config('portal.per_page', 15))
                : null,
        ]);
    }

    public function create(PortalContext $context, PortalTicketService $tickets)
    {
        $customer = $context->customerOrFail();
        abort_unless($tickets->available(), 404);

        return view('portal::portal.tickets.create', [
            'customer' => $customer,
            'categories' => $tickets->categories(),
            'priorities' => (array) config('portal.tickets.priorities', []),
        ]);
    }

    public function store(StoreTicketRequest $request, PortalContext $context, PortalTicketService $tickets)
    {
        $customer = $context->customerOrFail();
        $ticket = $tickets->create($customer, $request->user(), $request->validated());

        return redirect()
            ->route('portal.tickets.show', $ticket->id)
            ->with('message', __('Votre ticket :code a bien été créé.', ['code' => $ticket->code]));
    }

    public function show(int $ticket, PortalContext $context, PortalTicketService $tickets)
    {
        $customer = $context->customerOrFail();

        return view('portal::portal.tickets.show', [
            'customer' => $customer,
            'ticket' => $tickets->find($customer, $ticket),
        ]);
    }

    public function reply(ReplyTicketRequest $request, int $ticket, PortalContext $context, PortalTicketService $tickets)
    {
        $customer = $context->customerOrFail();
        $model = $tickets->find($customer, $ticket);
        $tickets->reply($customer, $model, (string) $request->validated()['body']);

        return back()->with('message', __('Votre réponse a été envoyée.'));
    }
}

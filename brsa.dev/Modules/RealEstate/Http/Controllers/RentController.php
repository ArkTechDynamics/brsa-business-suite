<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Modules\RealEstate\Entities\Lease;
use Modules\RealEstate\Entities\RentInvoice;
use Modules\RealEstate\Http\Requests\RentPaymentRequest;
use Modules\RealEstate\Services\RentService;

class RentController extends Controller
{
    public function index(Request $request)
    {
        $invoices = RentInvoice::with(['lease.unit.property', 'lease.tenant'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = $request->q;
                $query->where(fn ($sub) => $sub->where('code', 'like', "%{$q}%")
                    ->orWhereHas('lease', fn ($lease) => $lease->where('code', 'like', "%{$q}%"))
                    ->orWhereHas('lease.tenant', fn ($tenant) => $tenant->where('name', 'like', "%{$q}%")
                        ->orWhere('company_name', 'like', "%{$q}%")));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('lease_id'), fn ($query) => $query->where('lease_id', $request->lease_id))
            ->when($request->filled('period'), function ($query) use ($request) {
                $start = Carbon::createFromFormat('Y-m', $request->period)->startOfMonth();
                $query->whereBetween('period_start', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'issued' => (float) RentInvoice::where('status', '!=', 'cancelled')->sum('total_amount'),
            'collected' => (float) RentInvoice::where('status', '!=', 'cancelled')->sum('paid_amount'),
            'receivable' => RentInvoice::whereIn('status', ['posted', 'partially_paid'])->get()
                ->sum(fn (RentInvoice $invoice) => $invoice->balance()),
        ];

        return view('realestate::backend.rents.index', [
            'invoices' => $invoices,
            'leases' => Lease::orderBy('code')->get(['id', 'code']),
            'totals' => $totals,
        ]);
    }

    public function show(RentInvoice $invoice)
    {
        $invoice->load([
            'lease.unit.property',
            'lease.tenant',
            'lease.owner',
            'customer',
            'payments.creator',
            'reminders.creator',
            'sale',
        ]);

        return view('realestate::backend.rents.show', [
            'invoice' => $invoice,
            'paymentMethods' => config('realestate.payment_methods'),
            'reminderLevels' => config('realestate.reminder_levels'),
            'reminderChannels' => config('realestate.reminder_channels'),
        ]);
    }

    public function generate(Request $request, RentService $service)
    {
        $data = $request->validate([
            'until' => 'nullable|date',
            'lease_id' => 'nullable|integer|exists:realestate_leases,id',
        ]);

        $lease = isset($data['lease_id']) ? Lease::find($data['lease_id']) : null;
        $count = $service->generateInvoices(
            isset($data['until']) ? Carbon::parse($data['until']) : null,
            $lease
        );

        return redirect()->route('realestate.rents.index')
            ->with('message', $count . ' facture(s) de loyer générée(s).');
    }

    public function post(RentInvoice $invoice, RentService $service)
    {
        $service->post($invoice);

        return back()->with('message', 'Facture émise.');
    }

    public function storePayment(RentPaymentRequest $request, RentInvoice $invoice, RentService $service)
    {
        $service->recordPayment($invoice, $request->validated());

        return back()->with('message', 'Encaissement enregistré.');
    }

    public function remind(Request $request, RentInvoice $invoice, RentService $service)
    {
        $data = $request->validate([
            'level' => 'required|integer|min:1|max:4',
            'channel' => 'required|in:email,sms,whatsapp,letter',
            'notes' => 'nullable|string|max:2000',
            'mark_sent' => 'nullable|boolean',
        ]);

        $service->registerReminder($invoice, $data);

        return back()->with('message', 'Relance enregistrée.');
    }

    public function quittance(Request $request, RentInvoice $invoice, RentService $service)
    {
        $service->issueQuittance($invoice, $request->input('note'));

        return back()->with('message', 'Quittance disponible.');
    }
}

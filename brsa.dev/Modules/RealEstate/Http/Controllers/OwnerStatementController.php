<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Modules\RealEstate\Entities\Owner;
use Modules\RealEstate\Entities\OwnerStatement;
use Modules\RealEstate\Services\OwnerStatementService;

class OwnerStatementController extends Controller
{
    public function index(Request $request)
    {
        $statements = OwnerStatement::with('owner')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('owner_id'), fn ($query) => $query->where('owner_id', $request->owner_id))
            ->when($request->filled('period'), function ($query) use ($request) {
                $start = Carbon::createFromFormat('Y-m', $request->period)->startOfMonth();
                $query->whereBetween('period_start', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('realestate::backend.owner-statements.index', [
            'statements' => $statements,
            'owners' => Owner::orderBy('name')->get(['id', 'name', 'company_name']),
            'paymentMethods' => config('realestate.payment_methods'),
        ]);
    }

    public function show(OwnerStatement $statement)
    {
        $statement->load(['owner', 'lines', 'payouts']);

        return view('realestate::backend.owner-statements.show', [
            'statement' => $statement,
            'paymentMethods' => config('realestate.payment_methods'),
        ]);
    }

    public function generate(Request $request, OwnerStatementService $service)
    {
        $data = $request->validate([
            'period' => 'required|date_format:Y-m',
            'owner_id' => 'nullable|integer|exists:realestate_owners,id',
            'tax_withheld' => 'nullable|numeric|min:0',
        ]);

        $start = Carbon::createFromFormat('Y-m', $data['period'])->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $tax = (float) ($data['tax_withheld'] ?? 0);

        if (!empty($data['owner_id'])) {
            $statement = $service->generate(Owner::findOrFail($data['owner_id']), $start, $end, $tax);

            return redirect()->route('realestate.owner-statements.show', $statement)
                ->with('message', 'Relevé propriétaire généré.');
        }

        $count = $service->generateForAll($start, $end, $tax);

        return redirect()->route('realestate.owner-statements.index')
            ->with('message', $count . ' relevé(s) propriétaire généré(s).');
    }

    public function approve(OwnerStatement $statement, OwnerStatementService $service)
    {
        $service->approve($statement);

        return back()->with('message', 'Relevé approuvé.');
    }

    public function payout(Request $request, OwnerStatement $statement, OwnerStatementService $service)
    {
        $data = $request->validate([
            'payout_date' => 'required|date',
            'payment_method' => 'required|in:cash,bank,cheque,wave,orange_money,other',
            'bank_reference' => 'nullable|string|max:80',
            'status' => 'required|in:pending,paid',
            'notes' => 'nullable|string|max:2000',
        ]);

        $service->payout($statement, $data);

        return back()->with('message', 'Reversement enregistré.');
    }
}

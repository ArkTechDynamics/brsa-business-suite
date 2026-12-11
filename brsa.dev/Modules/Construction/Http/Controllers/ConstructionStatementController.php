<?php

namespace Modules\Construction\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use Illuminate\Http\Request;
use Modules\Construction\Entities\ConstructionSite;
use Modules\Construction\Entities\ConstructionStatement;
use Modules\Construction\Enums\StatementStatus;
use Modules\Construction\Services\ConstructionStatementService;

class ConstructionStatementController extends Controller
{
    public function __construct(private ConstructionStatementService $statements)
    {
    }

    public function index(ConstructionSite $site)
    {
        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'statements']);
    }

    public function create(ConstructionSite $site)
    {
        $previous = $site->statements()
            ->whereIn('status', ['certified', 'invoiced', 'paid'])
            ->orderByDesc('statement_no')
            ->first();

        $draft = new ConstructionStatement([
            'site_id' => $site->id,
            'statement_no' => ((int) $site->statements()->max('statement_no')) + 1,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->toDateString(),
            'statement_date' => now()->toDateString(),
            'previous_cumulative_amount' => $previous?->cumulative_amount ?? 0,
            'other_deductions' => 0,
            'vat_rate' => config('construction.vat_rate_default', 18),
        ]);
        $draft->setRelation('site', $site);

        $items = $this->statements->lineableItems($draft);

        return view('construction::backend.statements.create', compact('site', 'draft', 'items'));
    }

    public function store(Request $request, ConstructionSite $site)
    {
        $data = $this->validated($request);

        $statement = $this->statements->create($site, $data, $data['items'] ?? []);

        return redirect()->route('construction.statements.show', $statement)
            ->with('message', __('Situation créée en brouillon.'));
    }

    public function show(ConstructionStatement $statement)
    {
        $statement->load(['site.customer', 'lines.lot', 'sale', 'certifiedBy', 'creator', 'reserves']);

        $sales = $statement->site->customer_id
            ? Sale::where('customer_id', $statement->site->customer_id)->orderByDesc('id')->limit(50)->get(['id', 'reference_no', 'grand_total', 'payment_status'])
            : collect();

        return view('construction::backend.statements.show', compact('statement', 'sales'));
    }

    public function update(Request $request, ConstructionStatement $statement)
    {
        $data = $this->validated($request);
        $items = $request->has('items') ? ($data['items'] ?? []) : null;

        $this->statements->update($statement, $data, $items);

        return redirect()->route('construction.statements.show', $statement)
            ->with('message', __('Situation mise à jour.'));
    }

    public function submit(ConstructionStatement $statement)
    {
        $this->statements->submit($statement);

        return back()->with('message', __('Situation soumise pour validation.'));
    }

    public function approve(ConstructionStatement $statement)
    {
        $this->statements->approve($statement);

        return back()->with('message', __('Situation approuvée.'));
    }

    public function certify(ConstructionStatement $statement)
    {
        $this->statements->certify($statement);

        return back()->with('message', __('Situation certifiée : les quantités sont verrouillées.'));
    }

    public function invoice(Request $request, ConstructionStatement $statement)
    {
        $data = $request->validate([
            'sale_id' => 'required|exists:sales,id',
        ]);

        $this->statements->invoice($statement, (int) $data['sale_id']);

        return back()->with('message', __('Situation rattachée à la vente sélectionnée.'));
    }

    public function reject(Request $request, ConstructionStatement $statement)
    {
        $data = $request->validate([
            'rejection_reason' => 'required|string|max:2000',
        ]);

        $this->statements->reject($statement, $data['rejection_reason']);

        return back()->with('message', __('Situation rejetée.'));
    }

    public function cancel(ConstructionStatement $statement)
    {
        $this->statements->cancel($statement);

        return back()->with('message', __('Situation annulée.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
            'statement_date' => 'nullable|date',
            'vat_rate' => 'nullable|numeric|min:0|max:100',
            'other_deductions' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'items' => 'nullable|array',
            'items.*' => 'nullable|numeric|min:0',
        ]);
    }
}

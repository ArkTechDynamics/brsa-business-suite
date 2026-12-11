<?php

namespace Modules\Construction\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Construction\Entities\ConstructionSite;
use Modules\Construction\Entities\ConstructionSiteCost;
use Modules\Construction\Entities\ConstructionSubcontract;
use Modules\Construction\Entities\ConstructionVariationOrder;
use Modules\Construction\Enums\VariationOrderStatus;
use Modules\Construction\Services\ConstructionSequenceService;

class ConstructionFinanceController extends Controller
{
    public function __construct(private ConstructionSequenceService $sequences)
    {
    }

    // -----------------------------------------------------------------
    // Sous-traitance
    // -----------------------------------------------------------------
    public function subcontractIndex(ConstructionSite $site)
    {
        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'subcontracts']);
    }

    public function subcontractStore(Request $request, ConstructionSite $site)
    {
        $data = $this->validateSubcontract($request, $site, null);
        $data['subcontract_no'] = $data['subcontract_no'] ?? $this->sequences->nextSubcontractNo();
        $site->subcontracts()->create($data);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'subcontracts'])
            ->with('message', __('Contrat de sous-traitance enregistré.'));
    }

    public function subcontractUpdate(Request $request, ConstructionSubcontract $subcontract)
    {
        $data = $this->validateSubcontract($request, $subcontract->site, $subcontract);
        $subcontract->update($data);

        return redirect()->route('construction.sites.show', ['site' => $subcontract->site_id, 'tab' => 'subcontracts'])
            ->with('message', __('Sous-traitance mise à jour.'));
    }

    private function validateSubcontract(Request $request, ConstructionSite $site, ?ConstructionSubcontract $subcontract): array
    {
        return $request->validate([
            'supplier_id' => 'nullable|exists:suppliers,id',
            'lot_id' => ['nullable', 'integer', Rule::exists('construction_lots', 'id')->where('site_id', $site->id)],
            'subcontract_no' => 'nullable|string|max:40|unique:construction_subcontracts,subcontract_no' . ($subcontract ? ',' . $subcontract->id : ''),
            'title' => 'required|string|max:191',
            'amount' => 'required|numeric|min:0',
            'retention_rate' => 'nullable|numeric|min:0|max:100',
            'advance_amount' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:' . implode(',', array_keys(\Modules\Construction\Enums\SubcontractStatus::labels())),
            'document_id' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
        ]);
    }

    // -----------------------------------------------------------------
    // Coûts
    // -----------------------------------------------------------------
    public function costIndex(ConstructionSite $site)
    {
        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'costs']);
    }

    public function costStore(Request $request, ConstructionSite $site)
    {
        $data = $request->validate([
            'cost_date' => 'required|date',
            'cost_type' => 'required|in:' . implode(',', array_keys(config('construction.cost_types'))),
            'source_type' => 'required|in:' . implode(',', array_keys(config('construction.cost_source_types'))),
            'source_id' => 'nullable|integer|min:0',
            'label' => 'required|string|max:191',
            'amount' => 'required|numeric|min:0',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'notes' => 'nullable|string',
        ]);

        $data['created_by'] = auth()->id();
        $site->costs()->create($data);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'costs'])
            ->with('message', __('Coût enregistré.'));
    }

    public function costDestroy(ConstructionSiteCost $cost)
    {
        $siteId = $cost->site_id;
        $cost->delete();

        return redirect()->route('construction.sites.show', ['site' => $siteId, 'tab' => 'costs'])
            ->with('message', __('Coût supprimé.'));
    }

    // -----------------------------------------------------------------
    // Avenants
    // -----------------------------------------------------------------
    public function variationOrderIndex(Request $request)
    {
        $query = ConstructionVariationOrder::with('site')->latest('id');

        if ($request->filled('site_id')) {
            $query->where('site_id', $request->site_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->paginate(20)->withQueryString();
        $statuses = VariationOrderStatus::labels();
        $sites = ConstructionSite::orderBy('code')->get(['id', 'code', 'name']);

        return view('construction::backend.variation-orders.index', compact('orders', 'statuses', 'sites'));
    }

    public function variationOrderStore(Request $request, ConstructionSite $site)
    {
        $data = $request->validate([
            'title' => 'required|string|max:191',
            'description' => 'nullable|string',
            'amount_delta' => 'required|numeric',
            'time_extension_days' => 'nullable|integer|min:0',
            'status' => 'required|in:draft,submitted',
            'document_id' => 'nullable|integer|min:1',
        ]);

        $data['code'] = $this->sequences->nextVariationCode();
        $data['time_extension_days'] = $data['time_extension_days'] ?? 0;
        $site->variationOrders()->create($data);

        return redirect()->route('construction.sites.show', ['site' => $site, 'tab' => 'variations'])
            ->with('message', __('Avenant enregistré.'));
    }

    public function variationOrderApprove(ConstructionVariationOrder $order)
    {
        if ($order->getRawOriginal('status') !== 'submitted') {
            throw ValidationException::withMessages([
                'status' => __('Seul un avenant soumis peut être approuvé.'),
            ]);
        }

        $order->update([
            'status' => VariationOrderStatus::Approved->value,
            'approved_at' => now(),
            'approved_by' => auth()->id(),
        ]);

        return redirect()->route('construction.sites.show', ['site' => $order->site_id, 'tab' => 'variations'])
            ->with('message', __('Avenant approuvé : le plafond contractuel est mis à jour.'));
    }
}

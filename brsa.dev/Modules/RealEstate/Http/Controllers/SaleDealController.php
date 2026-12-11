<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Modules\RealEstate\Entities\Mandate;
use Modules\RealEstate\Entities\Property;
use Modules\RealEstate\Entities\SaleDeal;
use Modules\RealEstate\Entities\Unit;
use Modules\RealEstate\Enums\SaleDealStatus;
use Modules\RealEstate\Http\Requests\SaleDealRequest;
use Modules\RealEstate\Services\CommissionService;
use Modules\RealEstate\Services\ReferenceService;

class SaleDealController extends Controller
{
    public function index(Request $request)
    {
        $deals = SaleDeal::with(['buyer', 'property', 'unit', 'mandate'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = $request->q;
                $query->where(fn ($sub) => $sub->where('code', 'like', "%{$q}%")
                    ->orWhereHas('buyer', fn ($buyer) => $buyer->where('name', 'like', "%{$q}%")
                        ->orWhere('company_name', 'like', "%{$q}%")));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('realestate::backend.sale-deals.index', [
            'deals' => $deals,
            'statuses' => SaleDealStatus::cases(),
        ]);
    }

    public function create()
    {
        return view('realestate::backend.sale-deals.form', $this->formData());
    }

    public function store(SaleDealRequest $request, ReferenceService $references, CommissionService $commissions)
    {
        $data = $request->validated();
        $data['code'] = $data['code'] ?: $references->next('sale_deal');
        $data['created_by'] = auth()->id();

        if ($data['status'] === SaleDealStatus::Completed->value) {
            $data['completed_at'] = $data['completed_at'] ?? now();
        }

        $deal = SaleDeal::create($data);
        $this->afterStatusChange($deal, $commissions);

        return redirect()->route('realestate.sale-deals.index')
            ->with('message', 'Transaction de vente enregistrée.');
    }

    public function edit(SaleDeal $deal)
    {
        return view('realestate::backend.sale-deals.form', $this->formData($deal));
    }

    public function update(SaleDealRequest $request, SaleDeal $deal, CommissionService $commissions)
    {
        $data = $request->validated();

        if ($data['status'] === SaleDealStatus::Completed->value && !$deal->completed_at) {
            $data['completed_at'] = $data['completed_at'] ?? now();
        }

        $deal->update($data);
        $this->afterStatusChange($deal->fresh(), $commissions);

        return redirect()->route('realestate.sale-deals.index')
            ->with('message', 'Transaction de vente mise à jour.');
    }

    private function afterStatusChange(SaleDeal $deal, CommissionService $commissions): void
    {
        if ($deal->status !== SaleDealStatus::Completed->value) {
            return;
        }

        if ($deal->unit_id && $deal->unit) {
            $deal->unit->update(['status' => 'sold']);
        }

        $commissions->onSaleDealCompleted($deal);
    }

    private function formData(?SaleDeal $deal = null): array
    {
        return [
            'deal' => $deal,
            'properties' => Property::orderBy('name')->get(['id', 'name']),
            'units' => Unit::with('property')->orderBy('name')->get(),
            'customers' => Customer::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'company_name']),
            'mandates' => Mandate::orderBy('code')->get(['id', 'code', 'mandate_type']),
            'statuses' => SaleDealStatus::cases(),
        ];
    }
}

<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tax;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Modules\RealEstate\Entities\Lease;
use Modules\RealEstate\Entities\Mandate;
use Modules\RealEstate\Entities\Owner;
use Modules\RealEstate\Entities\Tenant;
use Modules\RealEstate\Entities\Unit;
use Modules\RealEstate\Http\Requests\LeaseRequest;
use Modules\RealEstate\Services\LeaseService;
use Modules\RealEstate\Services\ReferenceService;

class LeaseController extends Controller
{
    public function index(Request $request)
    {
        $leases = Lease::with(['unit.property', 'tenant', 'owner'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = $request->q;
                $query->where(fn ($sub) => $sub->where('code', 'like', "%{$q}%")
                    ->orWhereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', "%{$q}%")
                        ->orWhere('company_name', 'like', "%{$q}%"))
                    ->orWhereHas('unit', fn ($unit) => $unit->where('name', 'like', "%{$q}%")));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('owner_id'), fn ($query) => $query->where('owner_id', $request->owner_id))
            ->when($request->filled('tenant_id'), fn ($query) => $query->where('tenant_id', $request->tenant_id))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('realestate::backend.leases.index', [
            'leases' => $leases,
            'owners' => Owner::orderBy('name')->get(['id', 'name', 'company_name']),
            'tenants' => Tenant::orderBy('name')->get(['id', 'name', 'company_name']),
        ]);
    }

    public function create(Request $request)
    {
        $data = $this->formData();
        $data['selectedUnitId'] = (int) $request->query('unit_id', 0);

        return view('realestate::backend.leases.form', $data);
    }

    public function store(LeaseRequest $request, ReferenceService $references)
    {
        $data = $request->validated();
        $data['code'] = $data['code'] ?: $references->next('lease');
        $data['vat_applicable'] = $request->boolean('vat_applicable');
        $data['created_by'] = auth()->id();

        $lease = Lease::create($data);

        return redirect()->route('realestate.leases.show', $lease)
            ->with('message', 'Bail créé avec succès.');
    }

    public function show(Lease $lease)
    {
        $lease->load([
            'unit.property',
            'tenant',
            'owner',
            'mandate',
            'tax',
            'schedules.rentInvoice',
            'invoices.payments',
            'inspections',
        ]);

        return view('realestate::backend.leases.show', compact('lease'));
    }

    public function edit(Lease $lease)
    {
        return view('realestate::backend.leases.form', $this->formData($lease));
    }

    public function update(LeaseRequest $request, Lease $lease)
    {
        $data = $request->validated();
        $data['vat_applicable'] = $request->boolean('vat_applicable');
        $lease->update($data);

        return redirect()->route('realestate.leases.show', $lease)
            ->with('message', 'Bail mis à jour.');
    }

    public function destroy(Lease $lease)
    {
        if (!in_array($lease->status, ['draft', 'cancelled'], true)) {
            return back()->with('not_permitted', 'Seul un bail en brouillon ou annulé peut être supprimé.');
        }

        $lease->delete();

        return redirect()->route('realestate.leases.index')
            ->with('message', 'Bail supprimé.');
    }

    public function activate(Lease $lease, LeaseService $service)
    {
        $service->activate($lease);

        return redirect()->route('realestate.leases.show', $lease)
            ->with('message', 'Bail activé, échéancier généré et lot marqué comme loué.');
    }

    public function renew(Request $request, Lease $lease, LeaseService $service)
    {
        $data = $request->validate([
            'end_date' => 'required|date',
            'rent_amount' => 'nullable|numeric|min:0',
        ]);

        $service->renew(
            $lease,
            Carbon::parse($data['end_date']),
            isset($data['rent_amount']) ? (float) $data['rent_amount'] : null
        );

        return redirect()->route('realestate.leases.show', $lease)
            ->with('message', 'Bail renouvelé et échéancier complété.');
    }

    public function terminate(Request $request, Lease $lease, LeaseService $service)
    {
        $data = $request->validate([
            'termination_date' => 'required|date',
            'termination_reason' => 'nullable|string|max:2000',
        ]);

        $service->terminate($lease, Carbon::parse($data['termination_date']), $data['termination_reason'] ?? null);

        return redirect()->route('realestate.leases.show', $lease)
            ->with('message', 'Bail résilié. Les échéances futures non facturées ont été annulées.');
    }

    public function schedule(Lease $lease, LeaseService $service)
    {
        $created = $service->generateSchedules($lease);

        return redirect()->route('realestate.leases.show', $lease)
            ->with('message', $created . ' échéance(s) ajoutée(s) à l\'échéancier.');
    }

    private function formData(?Lease $lease = null): array
    {
        return [
            'lease' => $lease,
            'units' => Unit::with('property')->orderBy('name')->get(),
            'tenants' => Tenant::orderBy('name')->get(['id', 'name', 'company_name', 'status']),
            'owners' => Owner::orderBy('name')->get(['id', 'name', 'company_name']),
            'mandates' => Mandate::whereIn('status', ['draft', 'active'])->orderBy('code')->get(['id', 'code', 'mandate_type']),
            'taxes' => Tax::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'rate']),
            'leaseTypes' => config('realestate.lease_types'),
        ];
    }
}

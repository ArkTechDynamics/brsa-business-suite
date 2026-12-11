<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Modules\RealEstate\Entities\Tenant;
use Modules\RealEstate\Http\Requests\TenantRequest;
use Modules\RealEstate\Services\ReferenceService;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $tenants = Tenant::withCount('leases')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = $request->q;
                $query->where(fn ($sub) => $sub->where('code', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('company_name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%"));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('realestate::backend.tenants.index', compact('tenants'));
    }

    public function create()
    {
        return view('realestate::backend.tenants.form', $this->formData());
    }

    public function store(TenantRequest $request, ReferenceService $references)
    {
        $data = $request->validated();
        $data['code'] = $data['code'] ?: $references->next('tenant');

        $tenant = Tenant::create($data);

        return redirect()->route('realestate.tenants.show', $tenant)
            ->with('message', 'Locataire créé avec succès.');
    }

    public function show(Tenant $tenant)
    {
        $tenant->load([
            'customer',
            'leases.unit.property',
            'leases.invoices',
        ]);

        return view('realestate::backend.tenants.show', compact('tenant'));
    }

    public function edit(Tenant $tenant)
    {
        return view('realestate::backend.tenants.form', $this->formData($tenant));
    }

    public function update(TenantRequest $request, Tenant $tenant)
    {
        $tenant->update($request->validated());

        return redirect()->route('realestate.tenants.show', $tenant)
            ->with('message', 'Locataire mis à jour.');
    }

    public function destroy(Tenant $tenant)
    {
        if ($tenant->leases()->exists()) {
            return back()->with('not_permitted', 'Impossible de supprimer : ce locataire possède des baux.');
        }

        $tenant->delete();

        return redirect()->route('realestate.tenants.index')
            ->with('message', 'Locataire supprimé.');
    }

    private function formData(?Tenant $tenant = null): array
    {
        return [
            'tenant' => $tenant,
            'customers' => Customer::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'company_name']),
            'tenantTypes' => config('realestate.tenant_types'),
        ];
    }
}

<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Customer;
use Illuminate\Http\Request;
use Modules\RealEstate\Entities\Owner;
use Modules\RealEstate\Http\Requests\OwnerRequest;
use Modules\RealEstate\Services\ReferenceService;

class OwnerController extends Controller
{
    public function index(Request $request)
    {
        $owners = Owner::withCount(['properties', 'mandates', 'leases'])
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

        return view('realestate::backend.owners.index', compact('owners'));
    }

    public function create()
    {
        return view('realestate::backend.owners.form', $this->formData());
    }

    public function store(OwnerRequest $request, ReferenceService $references)
    {
        $data = $request->validated();
        $data['code'] = $data['code'] ?: $references->next('owner');
        $data['created_by'] = auth()->id();

        $owner = Owner::create($data);

        return redirect()->route('realestate.owners.show', $owner)
            ->with('message', 'Propriétaire créé avec succès.');
    }

    public function show(Owner $owner)
    {
        $owner->load([
            'customer',
            'properties.units',
            'mandates',
            'leases.unit',
            'statements',
            'payouts',
        ]);

        return view('realestate::backend.owners.show', compact('owner'));
    }

    public function edit(Owner $owner)
    {
        return view('realestate::backend.owners.form', $this->formData($owner));
    }

    public function update(OwnerRequest $request, Owner $owner)
    {
        $owner->update($request->validated());

        return redirect()->route('realestate.owners.show', $owner)
            ->with('message', 'Propriétaire mis à jour.');
    }

    public function destroy(Owner $owner)
    {
        if ($owner->properties()->exists() || $owner->leases()->exists() || $owner->mandates()->exists()) {
            return back()->with('not_permitted', 'Impossible de supprimer : ce propriétaire possède des biens, mandats ou baux.');
        }

        $owner->delete();

        return redirect()->route('realestate.owners.index')
            ->with('message', 'Propriétaire supprimé.');
    }

    private function formData(?Owner $owner = null): array
    {
        return [
            'owner' => $owner,
            'customers' => Customer::where('is_active', 1)->orderBy('name')->get(['id', 'name', 'company_name']),
            'countries' => Country::orderBy('name')->get(['id', 'name']),
            'ownerTypes' => config('realestate.owner_types'),
        ];
    }
}

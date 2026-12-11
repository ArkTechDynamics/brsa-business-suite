<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\RealEstate\Entities\Mandate;
use Modules\RealEstate\Entities\Owner;
use Modules\RealEstate\Entities\Property;
use Modules\RealEstate\Entities\Unit;
use Modules\RealEstate\Http\Requests\MandateRequest;
use Modules\RealEstate\Services\ReferenceService;

class MandateController extends Controller
{
    public function index(Request $request)
    {
        $mandates = Mandate::with(['owner', 'property', 'unit'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = $request->q;
                $query->where(fn ($sub) => $sub->where('code', 'like', "%{$q}%")
                    ->orWhereHas('owner', fn ($owner) => $owner->where('name', 'like', "%{$q}%")
                        ->orWhere('company_name', 'like', "%{$q}%")));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('mandate_type'), fn ($query) => $query->where('mandate_type', $request->mandate_type))
            ->when($request->filled('owner_id'), fn ($query) => $query->where('owner_id', $request->owner_id))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('realestate::backend.mandates.index', [
            'mandates' => $mandates,
            'owners' => Owner::orderBy('name')->get(['id', 'name', 'company_name']),
            'mandateTypes' => config('realestate.mandate_types'),
        ]);
    }

    public function create()
    {
        return view('realestate::backend.mandates.form', $this->formData());
    }

    public function store(MandateRequest $request, ReferenceService $references)
    {
        $data = $request->validated();
        $data['code'] = $data['code'] ?: $references->next('mandate');
        $data['is_exclusive'] = $request->boolean('is_exclusive');
        $data['commission_rate'] = isset($data['commission_rate']) && $data['commission_rate'] !== null
            ? round((float) $data['commission_rate'] / 100, 4)
            : null;
        $data['created_by'] = auth()->id();

        $mandate = Mandate::create($data);

        return redirect()->route('realestate.mandates.show', $mandate)
            ->with('message', 'Mandat créé avec succès.');
    }

    public function show(Mandate $mandate)
    {
        $mandate->load(['owner', 'property', 'unit', 'leases.tenant', 'commissions']);

        return view('realestate::backend.mandates.show', compact('mandate'));
    }

    public function edit(Mandate $mandate)
    {
        return view('realestate::backend.mandates.form', $this->formData($mandate));
    }

    public function update(MandateRequest $request, Mandate $mandate)
    {
        $data = $request->validated();
        $data['is_exclusive'] = $request->boolean('is_exclusive');
        $data['commission_rate'] = isset($data['commission_rate']) && $data['commission_rate'] !== null
            ? round((float) $data['commission_rate'] / 100, 4)
            : null;
        $mandate->update($data);

        return redirect()->route('realestate.mandates.show', $mandate)
            ->with('message', 'Mandat mis à jour.');
    }

    public function destroy(Mandate $mandate)
    {
        if ($mandate->leases()->exists()) {
            return back()->with('not_permitted', 'Impossible de supprimer : ce mandat est rattaché à des baux.');
        }

        $mandate->delete();

        return redirect()->route('realestate.mandates.index')
            ->with('message', 'Mandat supprimé.');
    }

    public function activate(Mandate $mandate)
    {
        if ($mandate->status !== 'draft') {
            return back()->with('not_permitted', 'Seul un mandat en brouillon peut être activé.');
        }

        $mandate->update(['status' => 'active', 'signed_at' => $mandate->signed_at ?? today()]);

        return back()->with('message', 'Mandat activé.');
    }

    public function terminate(Mandate $mandate)
    {
        if (!in_array($mandate->status, ['active', 'expired'], true)) {
            return back()->with('not_permitted', 'Ce mandat ne peut pas être résilié dans son état actuel.');
        }

        $mandate->update(['status' => 'terminated']);

        return back()->with('message', 'Mandat résilié.');
    }

    private function formData(?Mandate $mandate = null): array
    {
        return [
            'mandate' => $mandate,
            'owners' => Owner::orderBy('name')->get(['id', 'name', 'company_name']),
            'properties' => Property::orderBy('name')->get(['id', 'name']),
            'units' => Unit::with('property')->orderBy('name')->get(),
            'mandateTypes' => config('realestate.mandate_types'),
        ];
    }
}

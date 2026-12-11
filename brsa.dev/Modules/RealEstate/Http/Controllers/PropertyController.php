<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\Request;
use Modules\RealEstate\Entities\Owner;
use Modules\RealEstate\Entities\Property;
use Modules\RealEstate\Http\Requests\PropertyRequest;
use Modules\RealEstate\Services\ReferenceService;

class PropertyController extends Controller
{
    public function index(Request $request)
    {
        $properties = Property::with('owner')
            ->withCount('units')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = $request->q;
                $query->where(fn ($sub) => $sub->where('code', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('address', 'like', "%{$q}%")
                    ->orWhere('district', 'like', "%{$q}%"));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('property_type'), fn ($query) => $query->where('property_type', $request->property_type))
            ->when($request->filled('owner_id'), fn ($query) => $query->where('owner_id', $request->owner_id))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $owners = Owner::orderBy('name')->get(['id', 'name', 'company_name']);
        $propertyTypes = config('realestate.property_types');

        return view('realestate::backend.properties.index', compact('properties', 'owners', 'propertyTypes'));
    }

    public function create()
    {
        return view('realestate::backend.properties.form', $this->formData());
    }

    public function store(PropertyRequest $request, ReferenceService $references)
    {
        $data = $request->validated();
        $data['code'] = $data['code'] ?: $references->next('property');
        $data['created_by'] = auth()->id();
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = $data['is_published'] ? now() : null;
        $data['total_units'] = 0;

        $property = Property::create($data);

        return redirect()->route('realestate.properties.show', $property)
            ->with('message', 'Bien créé avec succès.');
    }

    public function show(Property $property)
    {
        $property->load([
            'owner',
            'country',
            'units.activeLease.tenant',
            'mandates',
        ]);

        return view('realestate::backend.properties.show', [
            'property' => $property,
            'unitTypes' => config('realestate.unit_types'),
            'unitStatuses' => config('realestate.unit_statuses', [
                'available' => 'Disponible', 'reserved' => 'Réservé', 'rented' => 'Loué',
                'sold' => 'Vendu', 'maintenance' => 'En travaux', 'inactive' => 'Inactif',
            ]),
        ]);
    }

    public function edit(Property $property)
    {
        return view('realestate::backend.properties.form', $this->formData($property));
    }

    public function update(PropertyRequest $request, Property $property)
    {
        $data = $request->validated();
        $data['is_published'] = $request->boolean('is_published');

        if ($data['is_published'] && !$property->published_at) {
            $data['published_at'] = now();
        } elseif (!$data['is_published']) {
            $data['published_at'] = null;
        }

        $property->update($data);

        return redirect()->route('realestate.properties.show', $property)
            ->with('message', 'Bien mis à jour.');
    }

    public function destroy(Property $property)
    {
        if ($property->units()->exists()) {
            return back()->with('not_permitted', 'Impossible de supprimer : ce bien contient des lots. Supprimez d\'abord les lots.');
        }

        $property->delete();

        return redirect()->route('realestate.properties.index')
            ->with('message', 'Bien supprimé.');
    }

    private function formData(?Property $property = null): array
    {
        return [
            'property' => $property,
            'owners' => Owner::where('status', 'active')->orderBy('name')->get(['id', 'name', 'company_name']),
            'countries' => Country::orderBy('name')->get(['id', 'name']),
            'propertyTypes' => config('realestate.property_types'),
        ];
    }
}

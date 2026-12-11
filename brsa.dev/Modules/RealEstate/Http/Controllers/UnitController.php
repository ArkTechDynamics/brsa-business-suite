<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\RealEstate\Entities\Property;
use Modules\RealEstate\Entities\Unit;
use Modules\RealEstate\Http\Requests\UnitRequest;

class UnitController extends Controller
{
    public function create(Property $property)
    {
        return view('realestate::backend.units.form', [
            'unit' => null,
            'property' => $property,
            'unitTypes' => config('realestate.unit_types'),
            'unitStatuses' => config('realestate.unit_statuses', [
                'available' => 'Disponible', 'reserved' => 'Réservé', 'rented' => 'Loué',
                'sold' => 'Vendu', 'maintenance' => 'En travaux', 'inactive' => 'Inactif',
            ]),
        ]);
    }

    public function store(UnitRequest $request, Property $property)
    {
        $data = $request->validated();
        $data['property_id'] = $property->id;
        $data['created_by'] = auth()->id();

        $property->units()->create($data);
        $this->syncUnitCount($property);

        return redirect()->route('realestate.properties.show', $property)
            ->with('message', 'Lot ajouté au bien.');
    }

    public function edit(Unit $unit)
    {
        return view('realestate::backend.units.form', [
            'unit' => $unit,
            'property' => $unit->property,
            'unitTypes' => config('realestate.unit_types'),
            'unitStatuses' => config('realestate.unit_statuses', [
                'available' => 'Disponible', 'reserved' => 'Réservé', 'rented' => 'Loué',
                'sold' => 'Vendu', 'maintenance' => 'En travaux', 'inactive' => 'Inactif',
            ]),
        ]);
    }

    public function update(UnitRequest $request, Unit $unit)
    {
        $unit->update($request->validated());

        return redirect()->route('realestate.properties.show', $unit->property_id)
            ->with('message', 'Lot mis à jour.');
    }

    public function destroy(Unit $unit)
    {
        if ($unit->leases()->exists() || $unit->maintenanceRequests()->exists()) {
            return back()->with('not_permitted', 'Impossible de supprimer : ce lot possède des baux ou des demandes de maintenance.');
        }

        $propertyId = $unit->property_id;
        $unit->delete();
        $this->syncUnitCount(Property::find($propertyId));

        return redirect()->route('realestate.properties.show', $propertyId)
            ->with('message', 'Lot supprimé.');
    }

    private function syncUnitCount(?Property $property): void
    {
        if ($property) {
            $property->update(['total_units' => $property->units()->count()]);
        }
    }
}

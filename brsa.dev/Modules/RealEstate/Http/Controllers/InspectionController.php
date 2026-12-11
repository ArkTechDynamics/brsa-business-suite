<?php

namespace Modules\RealEstate\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Modules\RealEstate\Entities\Inspection;
use Modules\RealEstate\Entities\Lease;
use Modules\RealEstate\Http\Requests\InspectionRequest;

class InspectionController extends Controller
{
    public function index(Request $request)
    {
        $inspections = Inspection::with(['lease.tenant', 'unit.property', 'inspector'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('inspection_type'), fn ($query) => $query->where('inspection_type', $request->inspection_type))
            ->when($request->filled('lease_id'), fn ($query) => $query->where('lease_id', $request->lease_id))
            ->latest('inspection_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('realestate::backend.inspections.index', [
            'inspections' => $inspections,
            'leases' => Lease::orderBy('code')->get(['id', 'code']),
            'inspectionTypes' => config('realestate.inspection_types'),
        ]);
    }

    public function create(Request $request)
    {
        return view('realestate::backend.inspections.form', [
            'inspection' => null,
            'leases' => Lease::with(['unit', 'tenant'])->orderBy('code')->get(),
            'users' => User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']),
            'inspectionTypes' => config('realestate.inspection_types'),
            'selectedLeaseId' => (int) $request->query('lease_id', 0),
        ]);
    }

    public function store(InspectionRequest $request, Lease $lease)
    {
        $inspection = $lease->inspections()->create($this->payload($request) + [
            'unit_id' => $lease->unit_id,
        ]);

        return redirect()->route('realestate.inspections.show', $inspection)
            ->with('message', 'État des lieux enregistré.');
    }

    public function storeStandalone(InspectionRequest $request)
    {
        $leaseData = $request->validate([
            'lease_id' => 'required|integer|exists:realestate_leases,id',
        ]);
        $lease = Lease::findOrFail($leaseData['lease_id']);

        $inspection = $lease->inspections()->create($this->payload($request) + [
            'unit_id' => $lease->unit_id,
        ]);

        return redirect()->route('realestate.inspections.show', $inspection)
            ->with('message', 'État des lieux enregistré.');
    }

    public function show(Inspection $inspection)
    {
        $inspection->load(['lease.unit.property', 'lease.tenant', 'unit', 'inspector']);

        return view('realestate::backend.inspections.show', compact('inspection'));
    }

    public function edit(Inspection $inspection)
    {
        return view('realestate::backend.inspections.form', [
            'inspection' => $inspection,
            'leases' => Lease::with(['unit', 'tenant'])->orderBy('code')->get(),
            'users' => User::where('is_active', 1)->where('is_deleted', 0)->orderBy('name')->get(['id', 'name']),
            'inspectionTypes' => config('realestate.inspection_types'),
            'selectedLeaseId' => (int) $inspection->lease_id,
        ]);
    }

    public function update(InspectionRequest $request, Inspection $inspection)
    {
        $leaseId = $request->input('lease_id', $inspection->lease_id);
        $lease = Lease::findOrFail($leaseId);

        $inspection->update($this->payload($request) + [
            'lease_id' => $lease->id,
            'unit_id' => $lease->unit_id,
        ]);

        return redirect()->route('realestate.inspections.show', $inspection)
            ->with('message', 'État des lieux mis à jour.');
    }

    private function payload(InspectionRequest $request): array
    {
        $data = $request->validated();

        $readings = array_filter([
            'water' => $data['meter_water'] ?? null,
            'electricity' => $data['meter_electricity'] ?? null,
            'gas' => $data['meter_gas'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        return [
            'inspection_type' => $data['inspection_type'],
            'inspection_date' => $data['inspection_date'],
            'inspector_id' => $data['inspector_id'] ?? null,
            'meter_readings' => $readings ?: null,
            'condition_notes' => isset($data['condition_notes']) && $data['condition_notes'] !== ''
                ? ['general' => $data['condition_notes']]
                : null,
            'deposit_deduction_amount' => $data['deposit_deduction_amount'] ?? 0,
            'status' => $data['status'],
        ];
    }
}

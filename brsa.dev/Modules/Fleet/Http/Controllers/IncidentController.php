<?php

namespace Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Fleet\Entities\Driver;
use Modules\Fleet\Entities\Incident;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Enums\IncidentSeverity;
use Modules\Fleet\Enums\IncidentStatus;
use Modules\Fleet\Enums\IncidentType;
use Modules\Fleet\Http\Requests\IncidentRequest;

class IncidentController extends Controller
{
    public function index(Request $request)
    {
        $query = Incident::with(['vehicle', 'driver'])->latest('incident_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('type')) {
            $query->where('incident_type', $request->input('type'));
        }
        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->input('vehicle_id'));
        }

        $stats = [
            'open' => Incident::where('status', '!=', IncidentStatus::Closed->value)->count(),
            'cost' => (float) Incident::sum('repair_cost'),
        ];

        return view('fleet::backend.incidents.index', [
            'incidents' => $query->paginate(20)->withQueryString(),
            'vehicles' => Vehicle::orderBy('code')->get(),
            'drivers' => Driver::where('status', 'active')->orderBy('name')->get(),
            'types' => IncidentType::cases(),
            'severities' => IncidentSeverity::cases(),
            'statuses' => IncidentStatus::cases(),
            'stats' => $stats,
        ]);
    }

    public function store(IncidentRequest $request)
    {
        $data = $request->validated();
        $data['status'] = $data['status'] ?? IncidentStatus::Open->value;
        $data['created_by'] = auth()->id();

        Incident::create($data);

        return back()->with('message', __('Incident enregistré.'));
    }

    public function update(IncidentRequest $request, Incident $incident)
    {
        $data = $request->validated();
        unset($data['vehicle_id']);
        if (empty($data['status'])) {
            unset($data['status']);
        } elseif ($data['status'] === IncidentStatus::Closed->value) {
            $data['closed_at'] = $incident->closed_at ?? now();
        } else {
            $data['closed_at'] = null;
        }

        $incident->update($data);

        return back()->with('message', __('Incident mis à jour.'));
    }

    public function close(Request $request, Incident $incident)
    {
        $data = $request->validate([
            'repair_cost' => ['nullable', 'numeric', 'min:0'],
            'insurance_claim_no' => ['nullable', 'string', 'max:60'],
            'closing_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $incident->update([
            'repair_cost' => $data['repair_cost'] ?? $incident->repair_cost,
            'insurance_claim_no' => $data['insurance_claim_no'] ?? $incident->insurance_claim_no,
            'status' => IncidentStatus::Closed,
            'closed_at' => now(),
            'description' => trim($incident->description . "\n" . ($data['closing_note'] ?? '')),
        ]);

        return back()->with('message', __('Incident clôturé.'));
    }
}

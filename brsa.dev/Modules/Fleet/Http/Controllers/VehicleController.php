<?php

namespace Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Fleet\Entities\Driver;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Enums\AssignmentStatus;
use Modules\Fleet\Enums\OdometerSource;
use Modules\Fleet\Enums\VehicleStatus;
use Modules\Fleet\Enums\VehicleType;
use Modules\Fleet\Http\Requests\VehicleRequest;
use Modules\Fleet\Services\FleetAlertService;
use Modules\Fleet\Services\FleetSequenceService;
use Modules\Fleet\Services\OdometerService;

class VehicleController extends Controller
{
    public function __construct(
        private readonly FleetSequenceService $sequences,
        private readonly OdometerService $odometers
    ) {
    }

    public function index(Request $request)
    {
        $query = Vehicle::with(['driver', 'warehouse'])->latest('id');

        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->where(function ($sub) use ($q) {
                $sub->where('code', 'like', "%{$q}%")
                    ->orWhere('plate_number', 'like', "%{$q}%")
                    ->orWhere('make', 'like', "%{$q}%")
                    ->orWhere('model', 'like', "%{$q}%")
                    ->orWhere('vin', 'like', "%{$q}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('type')) {
            $query->where('vehicle_type', $request->input('type'));
        }

        return view('fleet::backend.vehicles.index', [
            'vehicles' => $query->paginate(20)->withQueryString(),
            'statuses' => VehicleStatus::cases(),
            'types' => VehicleType::cases(),
        ]);
    }

    public function create()
    {
        return view('fleet::backend.vehicles.create', $this->formData());
    }

    public function store(VehicleRequest $request)
    {
        $data = $request->validated();
        $data['code'] = ($data['code'] ?? '') ?: $this->sequences->nextVehicleCode();
        $data['created_by'] = auth()->id();
        $data['status'] = $data['status'] ?? VehicleStatus::Available->value;
        $initialOdometer = (float) ($data['odometer'] ?? 0);
        $data['odometer'] = $initialOdometer;
        unset($data['odometer_reason'], $data['odometer_correction']);

        $vehicle = Vehicle::create($data);

        if ($initialOdometer > 0) {
            $this->odometers->record(
                $vehicle,
                $initialOdometer,
                OdometerSource::Manual,
                __('Relevé initial du véhicule'),
                auth()->id()
            );
        }

        return redirect()->route('fleet.vehicles.show', $vehicle)
            ->with('message', __('Véhicule créé avec succès.'));
    }

    public function show(Vehicle $vehicle, FleetAlertService $alerts)
    {
        $vehicle->load(['driver', 'warehouse']);

        $assignments = $vehicle->assignments()->with(['driver', 'project'])->latest('assigned_from')->limit(10)->get();
        $fuelLogs = $vehicle->fuelLogs()->with('driver')->latest('fueled_at')->limit(10)->get();
        $maintenanceOrders = $vehicle->maintenanceOrders()->with('supplier')->latest('requested_at')->limit(10)->get();
        $incidents = $vehicle->incidents()->with('driver')->latest('incident_at')->limit(10)->get();
        $odometerLogs = $vehicle->odometerLogs()->with('recorder')->latest('reading_date')->limit(10)->get();

        $stats = [
            'fuel' => $vehicle->totalFuelCost(),
            'maintenance' => $vehicle->totalMaintenanceCost(),
            'incidents' => $vehicle->totalIncidentCost(),
            'total' => $vehicle->totalCost(),
            'consumption' => $vehicle->consumptionL100(),
            'cost_per_km' => $vehicle->costPerKm(),
            'distance' => $vehicle->distanceCovered(),
        ];

        $vehicleAlerts = $alerts->vehicleAlerts($vehicle);

        return view('fleet::backend.vehicles.show', compact(
            'vehicle',
            'assignments',
            'fuelLogs',
            'maintenanceOrders',
            'incidents',
            'odometerLogs',
            'stats',
            'vehicleAlerts'
        ));
    }

    public function edit(Vehicle $vehicle)
    {
        return view('fleet::backend.vehicles.edit', array_merge(
            ['vehicle' => $vehicle],
            $this->formData()
        ));
    }

    public function update(VehicleRequest $request, Vehicle $vehicle)
    {
        $data = $request->validated();
        $odometer = isset($data['odometer']) ? (float) $data['odometer'] : null;
        $reason = $data['odometer_reason'] ?? null;
        $correction = (bool) ($data['odometer_correction'] ?? false);
        unset($data['odometer'], $data['odometer_reason'], $data['odometer_correction']);

        if (empty($data['code'])) {
            unset($data['code']);
        }

        if ($odometer !== null && $odometer != (float) $vehicle->odometer) {
            $this->odometers->record(
                $vehicle,
                $odometer,
                OdometerSource::Manual,
                $reason ?: __('Mise à jour depuis la fiche véhicule'),
                auth()->id(),
                null,
                $correction
            );
            $vehicle->refresh();
        }

        $vehicle->update($data);

        return redirect()->route('fleet.vehicles.show', $vehicle)
            ->with('message', __('Véhicule mis à jour.'));
    }

    public function destroy(Vehicle $vehicle)
    {
        if ($vehicle->assignments()->where('status', AssignmentStatus::Active->value)->exists()) {
            return back()->with('not_permitted', __('Impossible d\'archiver un véhicule avec une affectation active.'));
        }

        $vehicle->delete();

        return redirect()->route('fleet.vehicles.index')
            ->with('message', __('Véhicule archivé (suppression logique).'));
    }

    public function storeOdometer(Request $request, Vehicle $vehicle)
    {
        $data = $request->validate([
            'odometer' => ['required', 'numeric', 'min:0'],
            'reading_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'correction' => ['nullable', 'boolean'],
        ]);

        $this->odometers->record(
            $vehicle,
            (float) $data['odometer'],
            OdometerSource::Manual,
            $data['notes'] ?? null,
            auth()->id(),
            $data['reading_date'] ?? null,
            (bool) ($data['correction'] ?? false)
        );

        return back()->with('message', __('Relevé kilométrique enregistré.'));
    }

    private function formData(): array
    {
        return [
            'drivers' => Driver::orderBy('name')->get(),
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name']),
            'assets' => Schema::hasTable('assets')
                ? DB::table('assets')->orderBy('code')->limit(1000)->get(['id', 'code', 'name'])
                : collect(),
            'statuses' => VehicleStatus::cases(),
            'types' => VehicleType::cases(),
            'ownershipTypes' => \Modules\Fleet\Enums\OwnershipType::cases(),
            'fuelTypes' => \Modules\Fleet\Enums\FuelType::cases(),
            'odometerUnits' => config('fleet.odometer_units', []),
        ];
    }
}

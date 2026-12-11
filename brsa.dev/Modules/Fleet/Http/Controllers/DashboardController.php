<?php

namespace Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Fleet\Entities\FuelLog;
use Modules\Fleet\Entities\Incident;
use Modules\Fleet\Entities\MaintenanceOrder;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Enums\IncidentStatus;
use Modules\Fleet\Enums\MaintenanceStatus;
use Modules\Fleet\Enums\VehicleStatus;
use Modules\Fleet\Services\FleetAlertService;

class DashboardController extends Controller
{
    public function index(FleetAlertService $alerts)
    {
        $grouped = Vehicle::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [];
        foreach (VehicleStatus::cases() as $status) {
            $statusCounts[$status->value] = (int) ($grouped[$status->value] ?? 0);
        }

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $fuelMonth = (float) FuelLog::whereBetween('fueled_at', [$monthStart, $monthEnd])->sum('total_amount');
        $maintenanceMonth = (float) MaintenanceOrder::whereBetween('completed_at', [$monthStart, $monthEnd])->sum('total_cost');
        $incidentMonth = (float) Incident::whereBetween('incident_at', [$monthStart, $monthEnd])->sum('repair_cost');

        $openIncidents = Incident::where('status', '!=', IncidentStatus::Closed->value)->count();

        $openOrders = MaintenanceOrder::whereIn('status', [
            MaintenanceStatus::Requested->value,
            MaintenanceStatus::Approved->value,
            MaintenanceStatus::Scheduled->value,
            MaintenanceStatus::InProgress->value,
        ])->count();

        $averageConsumption = Vehicle::has('fuelLogs')->get()
            ->map(fn (Vehicle $vehicle) => $vehicle->consumptionL100())
            ->filter(fn ($value) => $value !== null)
            ->avg();

        $alertItems = $alerts->alerts();
        $alertCounts = $alerts->counts($alertItems);

        $recentOrders = MaintenanceOrder::with('vehicle')->latest('id')->limit(5)->get();
        $recentIncidents = Incident::with('vehicle')->latest('incident_at')->limit(5)->get();

        $totalVehicles = array_sum($statusCounts);

        return view('fleet::backend.dashboard.index', compact(
            'statusCounts',
            'totalVehicles',
            'fuelMonth',
            'maintenanceMonth',
            'incidentMonth',
            'openIncidents',
            'openOrders',
            'averageConsumption',
            'alertItems',
            'alertCounts',
            'recentOrders',
            'recentIncidents'
        ));
    }
}

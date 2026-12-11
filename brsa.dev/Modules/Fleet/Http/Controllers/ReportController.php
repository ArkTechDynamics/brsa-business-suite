<?php

namespace Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Fleet\Entities\FleetSetting;
use Modules\Fleet\Entities\Vehicle;

class ReportController extends Controller
{
    public function costs(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = $request->filled('from')
            ? Carbon::parse($request->input('from'))->startOfDay()
            : now()->startOfMonth();
        $to = $request->filled('to')
            ? Carbon::parse($request->input('to'))->endOfDay()
            : now()->endOfMonth();

        if ($to->lt($from)) {
            $to = $from->copy()->endOfDay();
        }

        $vehicles = Vehicle::with('driver')
            ->withSum(['fuelLogs as period_fuel_total' => fn ($q) => $q->whereBetween('fueled_at', [$from, $to])], 'total_amount')
            ->withSum(['maintenanceOrders as period_maintenance_total' => fn ($q) => $q->whereBetween('completed_at', [$from, $to])], 'total_cost')
            ->withSum(['incidents as period_incident_total' => fn ($q) => $q->whereBetween('incident_at', [$from, $to])], 'repair_cost')
            ->orderBy('code')
            ->get();

        $totals = [
            'fuel' => (float) $vehicles->sum('period_fuel_total'),
            'maintenance' => (float) $vehicles->sum('period_maintenance_total'),
            'incidents' => (float) $vehicles->sum('period_incident_total'),
        ];
        $totals['grand'] = $totals['fuel'] + $totals['maintenance'] + $totals['incidents'];

        return view('fleet::backend.reports.costs', compact('vehicles', 'totals', 'from', 'to'));
    }

    public function consumption(Request $request)
    {
        $vehicles = Vehicle::has('fuelLogs')->orderBy('code')->get();

        $rows = $vehicles->map(function (Vehicle $vehicle) {
            $logs = $vehicle->fuelLogs()->orderBy('odometer')->get();
            $fullTanks = $logs->where('is_full_tank', true);
            $first = $fullTanks->first();
            $last = $fullTanks->last();

            return [
                'vehicle' => $vehicle,
                'consumption' => $vehicle->consumptionL100(),
                'liters' => (float) $logs->sum('liters'),
                'amount' => (float) $logs->sum('total_amount'),
                'km' => ($first && $last) ? max(0.0, (float) $last->odometer - (float) $first->odometer) : 0.0,
                'last_fill' => $logs->last()?->fueled_at,
            ];
        });

        $average = $rows->pluck('consumption')->filter()->avg();
        $threshold = (int) FleetSetting::get(
            'consumption_alert_threshold',
            config('fleet.alerts.consumption_threshold_percent', 30)
        );

        return view('fleet::backend.reports.consumption', [
            'rows' => $rows,
            'average' => $average,
            'threshold' => $threshold,
        ]);
    }
}

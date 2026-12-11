<?php

namespace Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Fleet\Entities\Driver;
use Modules\Fleet\Entities\FuelLog;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Enums\FuelType;
use Modules\Fleet\Http\Requests\FuelLogRequest;
use Modules\Fleet\Services\FuelService;

class FuelLogController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'vehicle_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $logs = $this->filtered($request)
            ->with(['vehicle', 'driver', 'supplier'])
            ->latest('fueled_at')
            ->paginate(25)
            ->withQueryString();

        $totals = [
            'liters' => (float) $this->filtered($request)->sum('liters'),
            'amount' => (float) $this->filtered($request)->sum('total_amount'),
        ];

        return view('fleet::backend.fuel.index', [
            'logs' => $logs,
            'totals' => $totals,
            'vehicles' => Vehicle::orderBy('code')->get(),
            'drivers' => Driver::where('status', 'active')->orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'fuelTypes' => FuelType::cases(),
            'paymentMethods' => config('fleet.payment_methods', []),
        ]);
    }

    public function store(FuelLogRequest $request, FuelService $service)
    {
        $service->record($request->validated());

        return back()->with('message', __('Plein de carburant enregistré.'));
    }

    public function update(FuelLogRequest $request, FuelLog $fuelLog, FuelService $service)
    {
        $service->update($fuelLog, $request->validated());

        return back()->with('message', __('Plein de carburant mis à jour.'));
    }

    public function destroy(FuelLog $fuelLog)
    {
        $fuelLog->delete();

        return back()->with('message', __('Plein de carburant supprimé.'));
    }

    private function filtered(Request $request)
    {
        $query = FuelLog::query();

        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->input('vehicle_id'));
        }
        if ($request->filled('from')) {
            $query->where('fueled_at', '>=', Carbon::parse($request->input('from'))->startOfDay());
        }
        if ($request->filled('to')) {
            $query->where('fueled_at', '<=', Carbon::parse($request->input('to'))->endOfDay());
        }

        return $query;
    }
}

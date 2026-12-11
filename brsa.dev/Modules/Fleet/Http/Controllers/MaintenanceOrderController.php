<?php

namespace Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Fleet\Entities\MaintenanceItem;
use Modules\Fleet\Entities\MaintenanceOrder;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Enums\MaintenanceItemType;
use Modules\Fleet\Enums\MaintenanceStatus;
use Modules\Fleet\Enums\MaintenanceType;
use Modules\Fleet\Http\Requests\MaintenanceOrderRequest;
use Modules\Fleet\Services\MaintenanceService;

class MaintenanceOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = MaintenanceOrder::with(['vehicle', 'supplier'])->latest('requested_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('type')) {
            $query->where('maintenance_type', $request->input('type'));
        }
        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->input('vehicle_id'));
        }
        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->where(function ($sub) use ($q) {
                $sub->where('code', 'like', "%{$q}%")
                    ->orWhere('diagnosis', 'like', "%{$q}%");
            });
        }

        $stats = [
            'open' => MaintenanceOrder::whereIn('status', [
                MaintenanceStatus::Requested->value,
                MaintenanceStatus::Approved->value,
                MaintenanceStatus::Scheduled->value,
            ])->count(),
            'in_progress' => MaintenanceOrder::where('status', MaintenanceStatus::InProgress->value)->count(),
            'month_cost' => (float) MaintenanceOrder::whereBetween('completed_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total_cost'),
        ];

        return view('fleet::backend.maintenance.index', [
            'orders' => $query->paginate(20)->withQueryString(),
            'vehicles' => Vehicle::orderBy('code')->get(),
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'types' => MaintenanceType::cases(),
            'statuses' => MaintenanceStatus::cases(),
            'stats' => $stats,
        ]);
    }

    public function store(MaintenanceOrderRequest $request, MaintenanceService $service)
    {
        $order = $service->create($request->validated());

        return redirect()->route('fleet.maintenance.show', $order)
            ->with('message', __('Ordre d\'entretien :code créé.', ['code' => $order->code]));
    }

    public function show(MaintenanceOrder $order)
    {
        $order->load(['vehicle', 'supplier', 'items', 'creator', 'approver', 'expense']);

        return view('fleet::backend.maintenance.show', [
            'order' => $order,
            'itemTypes' => MaintenanceItemType::cases(),
        ]);
    }

    public function update(MaintenanceOrderRequest $request, MaintenanceOrder $order, MaintenanceService $service)
    {
        if (! $order->status->isOpen()) {
            return back()->with('not_permitted', __('Un ordre clôturé ou annulé ne peut plus être modifié.'));
        }

        $data = $request->validated();
        unset($data['vehicle_id']);

        $order->update($data);
        $service->recalculate($order);

        return back()->with('message', __('Ordre d\'entretien mis à jour.'));
    }

    public function approve(MaintenanceOrder $order, MaintenanceService $service)
    {
        $service->approve($order);

        return back()->with('message', __('Ordre approuvé.'));
    }

    public function schedule(Request $request, MaintenanceOrder $order, MaintenanceService $service)
    {
        $data = $request->validate([
            'scheduled_at' => ['required', 'date'],
        ]);

        $service->schedule($order, $data['scheduled_at']);

        return back()->with('message', __('Ordre planifié.'));
    }

    public function start(MaintenanceOrder $order, MaintenanceService $service)
    {
        $service->start($order);

        return back()->with('message', __('Entretien démarré : véhicule passé en maintenance.'));
    }

    public function complete(Request $request, MaintenanceOrder $order, MaintenanceService $service)
    {
        $data = $request->validate([
            'odometer' => ['nullable', 'numeric', 'min:0'],
            'parts_cost' => ['nullable', 'numeric', 'min:0'],
            'labor_cost' => ['nullable', 'numeric', 'min:0'],
            'other_cost' => ['nullable', 'numeric', 'min:0'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
        ]);

        $service->complete($order, $data);

        return back()->with('message', __('Entretien clôturé : kilométrage et prochaine échéance mis à jour.'));
    }

    public function cancel(Request $request, MaintenanceOrder $order, MaintenanceService $service)
    {
        $data = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->cancel($order, $data['cancel_reason'] ?? null);

        return back()->with('message', __('Ordre d\'entretien annulé.'));
    }

    public function storeItem(Request $request, MaintenanceOrder $order, MaintenanceService $service)
    {
        $data = $request->validate([
            'item_type' => ['required', Rule::in(array_column(MaintenanceItemType::cases(), 'value'))],
            'description' => ['required', 'string', 'max:191'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $service->addItem($order, $data);

        return back()->with('message', __('Ligne d\'entretien ajoutée.'));
    }

    public function destroyItem(MaintenanceOrder $order, MaintenanceItem $item, MaintenanceService $service)
    {
        abort_unless((int) $item->maintenance_order_id === (int) $order->id, 404);

        $service->removeItem($item);

        return back()->with('message', __('Ligne d\'entretien supprimée.'));
    }
}

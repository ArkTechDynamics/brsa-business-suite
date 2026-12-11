<?php

namespace Modules\Fleet\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Fleet\Entities\MaintenanceItem;
use Modules\Fleet\Entities\MaintenanceOrder;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Enums\MaintenanceItemType;
use Modules\Fleet\Enums\MaintenanceStatus;
use Modules\Fleet\Enums\VehicleStatus;

class MaintenanceService
{
    /** @var array<string, array<int, string>> */
    private const TRANSITIONS = [
        'requested' => ['approved', 'cancelled'],
        'approved' => ['scheduled', 'in_progress', 'cancelled'],
        'scheduled' => ['in_progress', 'cancelled'],
        'in_progress' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function __construct(
        private readonly OdometerService $odometers,
        private readonly FleetSequenceService $sequences
    ) {
    }

    public function create(array $data): MaintenanceOrder
    {
        return DB::transaction(function () use ($data) {
            $order = MaintenanceOrder::create([
                'code' => $this->sequences->nextMaintenanceCode(),
                'vehicle_id' => $data['vehicle_id'],
                'maintenance_type' => $data['maintenance_type'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'requested_at' => $data['requested_at'] ?? now()->toDateString(),
                'scheduled_at' => $data['scheduled_at'] ?? null,
                'odometer' => $data['odometer'] ?? null,
                'diagnosis' => $data['diagnosis'] ?? null,
                'parts_cost' => $data['parts_cost'] ?? 0,
                'labor_cost' => $data['labor_cost'] ?? 0,
                'other_cost' => $data['other_cost'] ?? 0,
                'status' => MaintenanceStatus::Requested,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $order->recalculateTotal();

            return $order->refresh();
        });
    }

    public function approve(MaintenanceOrder $order, ?int $userId = null): MaintenanceOrder
    {
        $this->assertTransition($order, MaintenanceStatus::Approved);

        $order->update([
            'status' => MaintenanceStatus::Approved,
            'approved_by' => $userId ?? auth()->id(),
        ]);

        return $order->refresh();
    }

    public function schedule(MaintenanceOrder $order, ?string $scheduledAt = null): MaintenanceOrder
    {
        $this->assertTransition($order, MaintenanceStatus::Scheduled);

        $order->update([
            'status' => MaintenanceStatus::Scheduled,
            'scheduled_at' => $scheduledAt ?: $order->scheduled_at,
        ]);

        return $order->refresh();
    }

    public function start(MaintenanceOrder $order): MaintenanceOrder
    {
        $this->assertTransition($order, MaintenanceStatus::InProgress);

        return DB::transaction(function () use ($order) {
            $order->update([
                'status' => MaintenanceStatus::InProgress,
                'started_at' => now(),
            ]);

            $order->vehicle?->update(['status' => VehicleStatus::Maintenance]);

            return $order->refresh();
        });
    }

    public function complete(MaintenanceOrder $order, array $data): MaintenanceOrder
    {
        if ($order->status !== MaintenanceStatus::InProgress) {
            throw ValidationException::withMessages([
                'status' => __('Seul un ordre en cours peut être clôturé (statut actuel : :status).', ['status' => $order->status->label()]),
            ]);
        }

        return DB::transaction(function () use ($order, $data) {
            $vehicle = $order->vehicle()->lockForUpdate()->firstOrFail();
            $odometer = (float) ($data['odometer'] ?? $vehicle->odometer);

            $this->odometers->record(
                $vehicle,
                $odometer,
                \Modules\Fleet\Enums\OdometerSource::Maintenance,
                __('Clôture de l\'entretien :code', ['code' => $order->code]),
                auth()->id()
            );

            $order->update([
                'status' => MaintenanceStatus::Completed,
                'completed_at' => now(),
                'odometer' => $odometer,
                'parts_cost' => $data['parts_cost'] ?? $order->parts_cost,
                'labor_cost' => $data['labor_cost'] ?? $order->labor_cost,
                'other_cost' => $data['other_cost'] ?? $order->other_cost,
                'diagnosis' => $data['diagnosis'] ?? $order->diagnosis,
            ]);

            $this->recalculate($order);

            $nextKm = (float) \Modules\Fleet\Entities\FleetSetting::get(
                'maintenance_next_km',
                config('fleet.maintenance.next_odometer_km', 10000)
            );
            $nextDays = (int) \Modules\Fleet\Entities\FleetSetting::get(
                'maintenance_next_days',
                config('fleet.maintenance.next_date_days', 180)
            );

            $vehicle->update([
                'next_maintenance_odometer' => $odometer + $nextKm,
                'next_maintenance_date' => now()->addDays($nextDays)->toDateString(),
                'status' => $vehicle->status === VehicleStatus::Maintenance ? VehicleStatus::Available : $vehicle->status,
            ]);

            return $order->refresh();
        });
    }

    public function cancel(MaintenanceOrder $order, ?string $reason = null): MaintenanceOrder
    {
        $this->assertTransition($order, MaintenanceStatus::Cancelled);

        return DB::transaction(function () use ($order, $reason) {
            $order->update([
                'status' => MaintenanceStatus::Cancelled,
                'notes' => trim((string) $order->notes . "\n" . (string) $reason),
            ]);

            if ($order->vehicle && $order->vehicle->status === VehicleStatus::Maintenance) {
                $order->vehicle->update(['status' => VehicleStatus::Available]);
            }

            return $order->refresh();
        });
    }

    public function addItem(MaintenanceOrder $order, array $data): MaintenanceItem
    {
        if (! $order->status->isOpen()) {
            throw ValidationException::withMessages([
                'item' => __('Impossible d\'ajouter une ligne à un ordre clôturé ou annulé.'),
            ]);
        }

        $quantity = (float) ($data['quantity'] ?? 1);
        $unitPrice = (float) ($data['unit_price'] ?? 0);

        $item = $order->items()->create([
            'item_type' => $data['item_type'],
            'description' => $data['description'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total' => round($quantity * $unitPrice, 4),
        ]);

        $this->recalculate($order);

        return $item;
    }

    public function removeItem(MaintenanceItem $item): void
    {
        $order = $item->order;
        $item->delete();

        if ($order) {
            $this->recalculate($order);
        }
    }

    /**
     * Si des lignes détaillées existent, elles pilotent les coûts ; sinon les
     * montants saisis manuellement sont conservés. Le total est toujours recalculé.
     */
    public function recalculate(MaintenanceOrder $order): void
    {
        $items = $order->items()->get();

        if ($items->isNotEmpty()) {
            $parts = $items->filter(fn ($item) => $item->item_type === MaintenanceItemType::Part)->sum('total');
            $labor = $items->filter(fn ($item) => $item->item_type === MaintenanceItemType::Labor)->sum('total');
            $services = $items->filter(fn ($item) => $item->item_type === MaintenanceItemType::Service)->sum('total');

            $order->parts_cost = $parts;
            $order->labor_cost = $labor;
            $order->other_cost = $services;
        }

        $order->total_cost = round((float) $order->parts_cost + (float) $order->labor_cost + (float) $order->other_cost, 4);
        $order->save();
    }

    private function assertTransition(MaintenanceOrder $order, MaintenanceStatus $target): void
    {
        $current = $order->status;
        $allowed = self::TRANSITIONS[$current->value] ?? [];

        if (! in_array($target->value, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => __('Transition de statut non autorisée : :from → :to.', [
                    'from' => $current->label(),
                    'to' => $target->label(),
                ]),
            ]);
        }
    }
}

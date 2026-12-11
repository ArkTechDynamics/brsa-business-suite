<?php

namespace Modules\Fleet\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Fleet\Entities\Assignment;
use Modules\Fleet\Entities\Driver;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Enums\AssignmentStatus;
use Modules\Fleet\Enums\DriverStatus;
use Modules\Fleet\Enums\OdometerSource;
use Modules\Fleet\Enums\VehicleStatus;

class AssignmentService
{
    public function __construct(
        private readonly OdometerService $odometers
    ) {
    }

    public function open(array $data): Assignment
    {
        return DB::transaction(function () use ($data) {
            $vehicle = Vehicle::whereKey($data['vehicle_id'])->lockForUpdate()->firstOrFail();
            $driver = ! empty($data['driver_id']) ? Driver::find($data['driver_id']) : null;

            if ($vehicle->status === VehicleStatus::Sold) {
                throw ValidationException::withMessages([
                    'vehicle_id' => __('Ce véhicule est archivé (vendu) et ne peut plus être affecté.'),
                ]);
            }

            if (in_array($vehicle->status, [VehicleStatus::Maintenance, VehicleStatus::OutOfService], true)) {
                throw ValidationException::withMessages([
                    'vehicle_id' => __('Ce véhicule est indisponible (:status).', ['status' => $vehicle->status->label()]),
                ]);
            }

            if ($vehicle->assignments()->where('status', AssignmentStatus::Active->value)->exists()) {
                throw ValidationException::withMessages([
                    'vehicle_id' => __('Ce véhicule a déjà une affectation active (règle R-FLT-04).'),
                ]);
            }

            $override = (bool) ($data['override_documents'] ?? false);
            $documentsValid = $vehicle->hasValidDocuments();

            if (! $documentsValid && ! $override) {
                throw ValidationException::withMessages([
                    'vehicle_id' => __('Assurance ou visite technique expirée : affectation bloquée (règle R-FLT-02).'),
                ]);
            }

            if (! $documentsValid && $override && blank($data['override_reason'] ?? null)) {
                throw ValidationException::withMessages([
                    'override_reason' => __('Un motif est obligatoire pour contourner l\'alerte documents.'),
                ]);
            }

            if ($driver) {
                if ($driver->status !== DriverStatus::Active) {
                    throw ValidationException::withMessages([
                        'driver_id' => __('Ce chauffeur n\'est pas actif.'),
                    ]);
                }

                if (! $driver->isLicenseValid() && ! $override) {
                    throw ValidationException::withMessages([
                        'driver_id' => __('Permis du chauffeur expiré : affectation bloquée (règle R-FLT-03).'),
                    ]);
                }
            }

            $odometerStart = (float) ($data['odometer_start'] ?? $vehicle->odometer);
            if ($odometerStart < (float) $vehicle->odometer) {
                throw ValidationException::withMessages([
                    'odometer_start' => __('Le kilométrage de départ ne peut pas être inférieur au relevé actuel du véhicule.'),
                ]);
            }

            $notes = trim((string) ($data['notes'] ?? ''));
            if ($override) {
                $notes = trim($notes . "\n[Dérogation documents] " . $data['override_reason']);
            }

            $assignment = $vehicle->assignments()->create([
                'driver_id' => $driver?->id,
                'assigned_from' => $data['assigned_from'],
                'odometer_start' => $odometerStart,
                'project_id' => $data['project_id'] ?? null,
                'construction_site_id' => $data['construction_site_id'] ?? null,
                'department' => $data['department'] ?? null,
                'purpose' => $data['purpose'] ?? null,
                'status' => AssignmentStatus::Active,
                'notes' => $notes ?: null,
                'created_by' => auth()->id(),
            ]);

            $vehicle->update(['status' => VehicleStatus::Assigned]);

            return $assignment;
        });
    }

    public function close(Assignment $assignment, array $data): Assignment
    {
        return DB::transaction(function () use ($assignment, $data) {
            $assignment->refresh();

            if ($assignment->status !== AssignmentStatus::Active) {
                throw ValidationException::withMessages([
                    'assignment' => __('Cette affectation est déjà clôturée.'),
                ]);
            }

            $vehicle = $assignment->vehicle()->lockForUpdate()->firstOrFail();
            $odometerEnd = (float) $data['odometer_end'];

            if ($odometerEnd < (float) $assignment->odometer_start) {
                throw ValidationException::withMessages([
                    'odometer_end' => __('Le kilométrage de fin ne peut pas être inférieur au kilométrage de départ (:start).', [
                        'start' => number_format((float) $assignment->odometer_start, 0, ',', ' '),
                    ]),
                ]);
            }

            $this->odometers->record(
                $vehicle,
                $odometerEnd,
                OdometerSource::Assignment,
                __('Clôture de l\'affectation #:id', ['id' => $assignment->id]),
                auth()->id()
            );

            $assignment->update([
                'assigned_until' => $data['assigned_until'] ?? now(),
                'odometer_end' => $odometerEnd,
                'status' => AssignmentStatus::Closed,
                'closed_by' => auth()->id(),
                'notes' => trim((string) $assignment->notes . "\n" . (string) ($data['notes'] ?? '')),
            ]);

            if ($vehicle->status === VehicleStatus::Assigned) {
                $vehicle->update(['status' => VehicleStatus::Available]);
            }

            return $assignment;
        });
    }
}

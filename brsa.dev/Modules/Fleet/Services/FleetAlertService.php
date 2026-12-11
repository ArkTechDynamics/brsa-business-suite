<?php

namespace Modules\Fleet\Services;

use Illuminate\Support\Facades\Route;
use Modules\Fleet\Entities\Driver;
use Modules\Fleet\Entities\FleetSetting;
use Modules\Fleet\Entities\Incident;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Enums\DriverStatus;
use Modules\Fleet\Enums\IncidentStatus;
use Modules\Fleet\Enums\VehicleStatus;

class FleetAlertService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function alerts(): array
    {
        $alerts = array_merge(
            $this->documentAlerts(),
            $this->licenseAlerts(),
            $this->maintenanceAlerts(),
            $this->incidentAlerts()
        );

        usort($alerts, fn ($a, $b) => ($a['sort'] ?? 0) <=> ($b['sort'] ?? 0));

        return $alerts;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function vehicleAlerts(Vehicle $vehicle): array
    {
        return array_values(array_filter(
            $this->documentAlerts($vehicle),
            fn ($alert) => (int) ($alert['vehicle_id'] ?? 0) === (int) $vehicle->id
        ));
    }

    /**
     * @param  array<int, array<string, mixed>>  $alerts
     * @return array<string, int>
     */
    public function counts(array $alerts): array
    {
        $counts = ['expired' => 0, 'critical' => 0, 'warning' => 0, 'info' => 0];
        foreach ($alerts as $alert) {
            $severity = $alert['severity'] ?? 'info';
            $counts[$severity] = ($counts[$severity] ?? 0) + 1;
        }

        return $counts;
    }

    private function documentAlerts(?Vehicle $only = null): array
    {
        $thresholds = $this->thresholdDays();
        $vehicles = $only
            ? collect([$only])
            : Vehicle::whereNotIn('status', [VehicleStatus::Sold->value])->get();

        $alerts = [];
        foreach ($vehicles as $vehicle) {
            $documents = [
                ['type' => 'insurance', 'label' => __('Assurance'), 'date' => $vehicle->insurance_expires_at],
                ['type' => 'technical_visit', 'label' => __('Visite technique'), 'date' => $vehicle->technical_visit_expires_at],
            ];

            foreach ($documents as $document) {
                if (! $document['date']) {
                    continue;
                }

                $days = (int) today()->diffInDays($document['date']->copy()->startOfDay(), false);
                $severity = $this->severityForDays($days, $thresholds);
                if (! $severity) {
                    continue;
                }

                $alerts[] = [
                    'type' => $document['type'],
                    'severity' => $severity,
                    'label' => $document['label'],
                    'subject' => $vehicle->code . ' · ' . $vehicle->plate_number,
                    'message' => $days < 0
                        ? __(':doc expirée depuis :days jour(s).', ['doc' => $document['label'], 'days' => abs($days)])
                        : __(':doc expire dans :days jour(s) (:date).', [
                            'doc' => $document['label'],
                            'days' => $days,
                            'date' => $document['date']->format('d/m/Y'),
                        ]),
                    'date' => $document['date']->format('d/m/Y'),
                    'days' => $days,
                    'vehicle_id' => $vehicle->id,
                    'url' => Route::has('fleet.vehicles.show') ? route('fleet.vehicles.show', $vehicle) : null,
                    'sort' => $days,
                ];
            }
        }

        return $alerts;
    }

    private function licenseAlerts(): array
    {
        $alerts = [];

        foreach (Driver::where('status', DriverStatus::Active->value)->get() as $driver) {
            if (! $driver->license_expires_at) {
                continue;
            }

            $days = $driver->licenseDaysLeft();
            $severity = $this->severityForDays($days, [30]);
            if (! $severity) {
                continue;
            }

            $alerts[] = [
                'type' => 'license',
                'severity' => $severity,
                'label' => __('Permis chauffeur'),
                'subject' => $driver->name,
                'message' => $days < 0
                    ? __('Permis expiré depuis :days jour(s).', ['days' => abs((int) $days)])
                    : __('Permis expire dans :days jour(s) (:date).', [
                        'days' => (int) $days,
                        'date' => $driver->license_expires_at->format('d/m/Y'),
                    ]),
                'date' => $driver->license_expires_at->format('d/m/Y'),
                'days' => $days,
                'url' => Route::has('fleet.drivers.index') ? route('fleet.drivers.index') : null,
                'sort' => $days,
            ];
        }

        return $alerts;
    }

    private function maintenanceAlerts(): array
    {
        $alerts = [];

        $vehicles = Vehicle::whereNotIn('status', [VehicleStatus::Sold->value])->get();
        foreach ($vehicles as $vehicle) {
            $dueByDate = $vehicle->next_maintenance_date && $vehicle->next_maintenance_date->lte(today()->addDays(7));
            $dueByKm = $vehicle->next_maintenance_odometer !== null && (float) $vehicle->odometer >= (float) $vehicle->next_maintenance_odometer;

            if (! $dueByDate && ! $dueByKm) {
                continue;
            }

            $reasons = [];
            if ($dueByKm) {
                $reasons[] = __('kilométrage atteint (:km km)', ['km' => number_format((float) $vehicle->next_maintenance_odometer, 0, ',', ' ')]);
            }
            if ($dueByDate) {
                $reasons[] = __('échéance du :date', ['date' => $vehicle->next_maintenance_date->format('d/m/Y')]);
            }

            $alerts[] = [
                'type' => 'maintenance',
                'severity' => $dueByKm || ($vehicle->next_maintenance_date && $vehicle->next_maintenance_date->lt(today())) ? 'critical' : 'warning',
                'label' => __('Entretien dû'),
                'subject' => $vehicle->code . ' · ' . $vehicle->plate_number,
                'message' => __('Entretien à prévoir : :reasons.', ['reasons' => implode(', ', $reasons)]),
                'date' => $vehicle->next_maintenance_date?->format('d/m/Y'),
                'days' => null,
                'url' => Route::has('fleet.vehicles.show') ? route('fleet.vehicles.show', $vehicle) : null,
                'sort' => -1,
            ];
        }

        return $alerts;
    }

    private function incidentAlerts(): array
    {
        $openDays = (int) FleetSetting::get('alert_incident_days', config('fleet.alerts.incident_open_days', 30));
        if ($openDays <= 0) {
            return [];
        }

        $alerts = [];
        $incidents = Incident::with('vehicle')
            ->where('status', '!=', IncidentStatus::Closed->value)
            ->where('incident_at', '<=', now()->subDays($openDays))
            ->get();

        foreach ($incidents as $incident) {
            $alerts[] = [
                'type' => 'incident',
                'severity' => 'warning',
                'label' => __('Incident ouvert'),
                'subject' => ($incident->vehicle?->code ?? '#' . $incident->vehicle_id) . ' · ' . $incident->typeLabel(),
                'message' => __('Incident ouvert depuis :days jour(s) : :type.', [
                    'days' => $incident->openDays(),
                    'type' => mb_strtolower($incident->typeLabel()),
                ]),
                'date' => $incident->incident_at?->format('d/m/Y'),
                'days' => $incident->openDays(),
                'url' => Route::has('fleet.incidents.index') ? route('fleet.incidents.index') : null,
                'sort' => 0,
            ];
        }

        return $alerts;
    }

    /**
     * @return array<int, int>
     */
    private function thresholdDays(): array
    {
        $raw = (string) FleetSetting::get('alert_document_days', config('fleet.alerts.document_days', '30,15,7'));

        return collect(explode(',', $raw))
            ->map(fn ($day) => (int) trim($day))
            ->filter(fn ($day) => $day > 0)
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $thresholds  triés croissant (ex. [7, 15, 30])
     */
    private function severityForDays(?int $days, array $thresholds): ?string
    {
        if ($days === null) {
            return null;
        }

        if ($days < 0) {
            return 'expired';
        }

        sort($thresholds);
        if (empty($thresholds)) {
            return null;
        }

        if ($days <= $thresholds[0]) {
            return 'critical';
        }
        if ($days <= ($thresholds[1] ?? $thresholds[0])) {
            return 'warning';
        }
        if ($days <= end($thresholds)) {
            return 'info';
        }

        return null;
    }
}

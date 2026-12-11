<?php

namespace Modules\Fleet\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Modules\Fleet\Entities\TelematicsPosition;
use Modules\Fleet\Entities\Vehicle;

/**
 * Ingestion et exploitation des positions télématiques flotte.
 *
 * Chaque position est dédupliquée par couple (vehicle_id, recorded_at) :
 * un rejeu de CSV ou un retry de webhook ne crée pas de doublon. Le compteur
 * kilométrique du véhicule n'est mis à jour que si la valeur reçue est
 * supérieure au relevé courant (jamais de régression silencieuse).
 */
class TelematicsService
{
    /**
     * Colonnes CSV acceptées (après normalisation des en-têtes).
     *
     * @var array<string, string>
     */
    private const HEADER_ALIASES = [
        'immatriculation' => 'plate_number',
        'plaque' => 'plate_number',
        'matricule' => 'plate_number',
        'date' => 'recorded_at',
        'datetime' => 'recorded_at',
        'horodatage' => 'recorded_at',
        'timestamp' => 'recorded_at',
        'lat' => 'latitude',
        'lng' => 'longitude',
        'lon' => 'longitude',
        'speed' => 'speed_kmh',
        'vitesse' => 'speed_kmh',
        'odometer' => 'odometer_km',
        'compteur' => 'odometer_km',
        'contact' => 'ignition',
    ];

    public function speedThreshold(): float
    {
        return (float) config('fleet.telematics.speed_threshold_kmh', 140);
    }

    public function isSuspiciousSpeed(?float $speed): bool
    {
        $threshold = $this->speedThreshold();

        return $speed !== null && $threshold > 0 && $speed > $threshold;
    }

    /**
     * Ingère un lot de positions (tableaux associatifs issus d'un CSV ou d'un JSON).
     *
     * @param array<int, array<string, mixed>> $positions
     * @return array{received: int, created: int, duplicates: int, suspicious: int, odometer_updates: int, skipped: int, errors: array<int, string>}
     */
    public function ingest(array $positions, string $source = 'api'): array
    {
        $stats = [
            'received' => 0,
            'created' => 0,
            'duplicates' => 0,
            'suspicious' => 0,
            'odometer_updates' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        foreach ($positions as $index => $position) {
            if (! is_array($position)) {
                $stats['skipped']++;
                $stats['errors'][] = 'Ligne ' . ($index + 1) . ' : format invalide.';

                continue;
            }

            $stats['received']++;

            try {
                $this->ingestOne($position, $source, $stats);
            } catch (\Throwable $e) {
                $stats['skipped']++;
                $stats['errors'][] = 'Ligne ' . ($index + 1) . ' : ' . $e->getMessage();
                Log::warning('fleet.telematics.line_skipped', [
                    'line' => $index + 1,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('fleet.telematics.import', [
            'source' => $source,
            'received' => $stats['received'],
            'created' => $stats['created'],
            'duplicates' => $stats['duplicates'],
            'suspicious' => $stats['suspicious'],
            'odometer_updates' => $stats['odometer_updates'],
            'skipped' => $stats['skipped'],
        ]);

        return $stats;
    }

    /**
     * Importe un fichier CSV (délimiteur « , » ou « ; » détecté automatiquement).
     *
     * @return array{received: int, created: int, duplicates: int, suspicious: int, odometer_updates: int, skipped: int, errors: array<int, string>}
     */
    public function ingestCsv(string $path, string $source = 'csv'): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new \InvalidArgumentException(__('Fichier CSV introuvable : :path', ['path' => $path]));
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new \RuntimeException(__('Impossible d\'ouvrir le fichier CSV : :path', ['path' => $path]));
        }

        try {
            $firstLine = (string) fgets($handle);
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            rewind($handle);

            $header = fgetcsv($handle, null, $delimiter);
            if (! is_array($header) || $header === [null]) {
                throw new \InvalidArgumentException(__('Fichier CSV vide ou sans en-tête.'));
            }

            $header = array_map(fn ($column) => $this->normalizeHeader((string) $column), $header);

            $rows = [];
            while (($data = fgetcsv($handle, null, $delimiter)) !== false) {
                if (! is_array($data)) {
                    continue;
                }

                $nonEmpty = array_filter($data, fn ($value) => $value !== null && trim((string) $value) !== '');
                if ($nonEmpty === []) {
                    continue;
                }

                $row = [];
                foreach ($header as $i => $column) {
                    if ($column === '') {
                        continue;
                    }
                    $row[$column] = $data[$i] ?? null;
                }
                $rows[] = $row;
            }
        } finally {
            fclose($handle);
        }

        return $this->ingest($rows, $source);
    }

    /**
     * Dernière position connue par véhicule (id le plus récent ingéré).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, TelematicsPosition>
     */
    public function latestPerVehicle(int $limit = 100)
    {
        return TelematicsPosition::query()
            ->whereIn('id', TelematicsPosition::query()->selectRaw('MAX(id)')->groupBy('vehicle_id'))
            ->with('vehicle')
            ->orderByDesc('recorded_at')
            ->limit($limit)
            ->get();
    }

    private function ingestOne(array $row, string $source, array &$stats): void
    {
        $vehicle = $this->resolveVehicle($row);
        if (! $vehicle) {
            throw new \InvalidArgumentException(__('véhicule introuvable (vehicle_id, code ou immatriculation).'));
        }

        $recordedAt = $this->parseDate($row['recorded_at'] ?? $row['date'] ?? $row['timestamp'] ?? null);
        if (! $recordedAt) {
            throw new \InvalidArgumentException(__('recorded_at manquant ou invalide.'));
        }

        $latitude = $this->parseNumber($row['latitude'] ?? $row['lat'] ?? null, 'latitude', -90, 90);
        $longitude = $this->parseNumber($row['longitude'] ?? $row['lng'] ?? $row['lon'] ?? null, 'longitude', -180, 180);
        if ($latitude === null || $longitude === null) {
            throw new \InvalidArgumentException(__('latitude / longitude manquantes.'));
        }

        $speed = $this->parseNumber($row['speed_kmh'] ?? $row['speed'] ?? null, 'speed_kmh', 0, null);
        $odometer = $this->parseNumber($row['odometer_km'] ?? $row['odometer'] ?? null, 'odometer_km', 0, null);
        $ignition = $this->parseBool($row['ignition'] ?? $row['ignition_on'] ?? null);

        $position = TelematicsPosition::firstOrCreate(
            ['vehicle_id' => $vehicle->id, 'recorded_at' => $recordedAt],
            [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'speed_kmh' => $speed,
                'odometer_km' => $odometer,
                'ignition' => $ignition,
                'source' => $source,
                'raw_payload' => $row,
            ]
        );

        if (! $position->wasRecentlyCreated) {
            $stats['duplicates']++;

            return;
        }

        $stats['created']++;

        if ($this->isSuspiciousSpeed($speed)) {
            $stats['suspicious']++;
            Log::warning('fleet.telematics.suspicious_speed', [
                'vehicle_id' => $vehicle->id,
                'plate_number' => $vehicle->plate_number,
                'speed_kmh' => $speed,
                'threshold_kmh' => $this->speedThreshold(),
                'recorded_at' => $recordedAt->toDateTimeString(),
            ]);
        }

        if ($odometer !== null && $odometer > (float) $vehicle->odometer) {
            $previous = (float) $vehicle->odometer;
            $vehicle->update(['odometer' => $odometer]);
            $stats['odometer_updates']++;

            Log::info('fleet.telematics.odometer_updated', [
                'vehicle_id' => $vehicle->id,
                'from' => $previous,
                'to' => $odometer,
                'recorded_at' => $recordedAt->toDateTimeString(),
            ]);
        }
    }

    private function resolveVehicle(array $row): ?Vehicle
    {
        if (! empty($row['vehicle_id']) && is_numeric($row['vehicle_id'])) {
            return Vehicle::find((int) $row['vehicle_id']);
        }

        foreach (['plate_number', 'plate', 'immatriculation'] as $key) {
            if (! empty($row[$key])) {
                $vehicle = Vehicle::where('plate_number', trim((string) $row[$key]))->first();
                if ($vehicle) {
                    return $vehicle;
                }
            }
        }

        if (! empty($row['code'])) {
            return Vehicle::where('code', trim((string) $row['code']))->first();
        }

        return null;
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value);
        }

        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseNumber(mixed $value, string $field, ?float $min = null, ?float $max = null): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $value = str_replace([' ', ','], ['', '.'], trim($value));
        }

        if (! is_numeric($value)) {
            throw new \InvalidArgumentException(__(':field non numérique.', ['field' => $field]));
        }

        $number = (float) $value;

        if ($min !== null && $number < $min) {
            throw new \InvalidArgumentException(__(':field hors limites (minimum :min).', ['field' => $field, 'min' => $min]));
        }

        if ($max !== null && $number > $max) {
            throw new \InvalidArgumentException(__(':field hors limites (maximum :max).', ['field' => $field, 'max' => $max]));
        }

        return $number;
    }

    private function parseBool(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (bool) $value;
        }

        return match (mb_strtolower(trim((string) $value))) {
            '1', 'true', 'yes', 'oui', 'on', 'running', 'marche' => true,
            '0', 'false', 'no', 'non', 'off', 'stopped', 'arret', 'arrêt' => false,
            default => null,
        };
    }

    private function normalizeHeader(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        $header = mb_strtolower(trim($header));
        $header = preg_replace('/[\s\-]+/u', '_', $header) ?? $header;

        return self::HEADER_ALIASES[$header] ?? $header;
    }
}

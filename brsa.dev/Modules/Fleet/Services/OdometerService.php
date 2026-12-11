<?php

namespace Modules\Fleet\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Fleet\Entities\OdometerLog;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Enums\OdometerSource;

class OdometerService
{
    /**
     * Enregistre un relevé kilométrique. Le kilométrage ne peut jamais
     * diminuer sans correction explicitement autorisée et motivée (R-FLT-01).
     */
    public function record(
        Vehicle $vehicle,
        float $odometer,
        OdometerSource|string $source = OdometerSource::Manual,
        ?string $notes = null,
        ?int $userId = null,
        ?string $readingDate = null,
        bool $allowCorrection = false
    ): OdometerLog {
        $source = $source instanceof OdometerSource ? $source : OdometerSource::from($source);
        $current = (float) $vehicle->odometer;

        if ($odometer < $current && (! $allowCorrection || blank($notes))) {
            throw ValidationException::withMessages([
                'odometer' => __('Le kilométrage saisi (:entered) est inférieur au relevé actuel (:current). Une correction nécessite un motif tracé (R-FLT-01).', [
                    'entered' => number_format($odometer, 0, ',', ' '),
                    'current' => number_format($current, 0, ',', ' '),
                ]),
            ]);
        }

        return DB::transaction(function () use ($vehicle, $odometer, $source, $notes, $userId, $readingDate, $current, $allowCorrection) {
            $log = $vehicle->odometerLogs()->create([
                'reading_date' => $readingDate ?: now()->toDateString(),
                'odometer' => $odometer,
                'source' => $source,
                'recorded_by' => $userId ?? auth()->id(),
                'notes' => $notes,
            ]);

            if ($odometer > $current || ($allowCorrection && $odometer < $current)) {
                $vehicle->update(['odometer' => $odometer]);
            }

            return $log;
        });
    }
}

<?php

namespace Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Fleet\Entities\TelematicsPosition;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Services\TelematicsService;

class TelematicsController extends Controller
{
    public function index(TelematicsService $service)
    {
        $latestPositions = $service->latestPerVehicle();
        $recentPositions = TelematicsPosition::query()
            ->with('vehicle')
            ->orderByDesc('recorded_at')
            ->limit(50)
            ->get();

        return view('fleet::backend.telematics.index', [
            'latestPositions' => $latestPositions,
            'recentPositions' => $recentPositions,
            'totalPositions' => TelematicsPosition::query()->count(),
            'vehiclesWithoutPosition' => Vehicle::query()->whereDoesntHave('telematicsPositions')->count(),
            'speedThreshold' => $service->speedThreshold(),
        ]);
    }

    /**
     * Webhook télématique (POST JSON, sans session ni CSRF).
     *
     * En-tête attendu : X-Telematics-Secret: <secret>
     * Corps : {"positions": [{"vehicle_id": 1, "recorded_at": "...", "latitude": ..., "longitude": ...}]}
     */
    public function webhook(Request $request, TelematicsService $service): JsonResponse
    {
        $secret = (string) config('fleet.telematics.webhook_secret', '');

        if ($secret === '') {
            return response()->json([
                'ok' => false,
                'message' => __('Webhook télématique non configuré (FLEET_TELEMATICS_SECRET).'),
            ], 503);
        }

        $provided = (string) ($request->header('X-Telematics-Secret') ?? $request->bearerToken() ?? '');
        if ($provided === '' || ! hash_equals($secret, $provided)) {
            return response()->json([
                'ok' => false,
                'message' => __('Secret télématique invalide.'),
            ], 401);
        }

        $data = $request->validate([
            'positions' => ['required', 'array', 'min:1', 'max:1000'],
            'positions.*.vehicle_id' => ['nullable', 'integer', 'min:1'],
            'positions.*.code' => ['nullable', 'string', 'max:40'],
            'positions.*.plate_number' => ['nullable', 'string', 'max:20'],
            'positions.*.recorded_at' => ['required', 'date'],
            'positions.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'positions.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            'positions.*.speed_kmh' => ['nullable', 'numeric', 'min:0'],
            'positions.*.odometer_km' => ['nullable', 'numeric', 'min:0'],
            'positions.*.ignition' => ['nullable', 'boolean'],
        ]);

        $stats = $service->ingest($data['positions'], 'api');

        return response()->json([
            'ok' => true,
            'stats' => $stats,
        ]);
    }
}

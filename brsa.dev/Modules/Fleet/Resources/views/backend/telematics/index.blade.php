@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-map-pin"></i> {{ __('Télématique flotte') }}</h4>
            <small class="text-muted">{{ __('Dernières positions connues par véhicule (import CSV ou webhook)') }}</small>
        </div>
        <div class="text-muted small">
            {{ __('Seuil de vitesse suspecte') }} : <strong>{{ number_format($speedThreshold, 0, ',', ' ') }} km/h</strong>
        </div>
    </div>

    @include('fleet::backend.partials.flashes')

    <div class="row mb-3">
        <div class="col-md-4 mb-2">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Positions enregistrées') }}</div>
                    <h4 class="mb-0">{{ number_format($totalPositions, 0, ',', ' ') }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-2">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Véhicules suivis') }}</div>
                    <h4 class="mb-0">{{ $latestPositions->count() }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-2">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Véhicules sans position') }}</div>
                    <h4 class="mb-0">{{ $vehiclesWithoutPosition }}</h4>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">
            <strong>{{ __('Dernière position par véhicule') }}</strong>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Véhicule') }}</th>
                            <th>{{ __('Horodatage') }}</th>
                            <th>{{ __('Coordonnées') }}</th>
                            <th>{{ __('Vitesse') }}</th>
                            <th>{{ __('Compteur') }}</th>
                            <th>{{ __('Contact') }}</th>
                            <th>{{ __('Source') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($latestPositions as $position)
                        <tr>
                            <td>
                                @if($position->vehicle)
                                    <a href="{{ route('fleet.vehicles.show', $position->vehicle) }}" class="font-weight-bold">{{ $position->vehicle->plate_number }}</a>
                                    <div class="text-muted small">{{ $position->vehicle->code }}</div>
                                @else
                                    <span class="text-muted">#{{ $position->vehicle_id }}</span>
                                @endif
                            </td>
                            <td>{{ $position->recorded_at?->format('d/m/Y H:i') }}</td>
                            <td class="small font-monospace">{{ $position->coordinates() }}</td>
                            <td>
                                @if($position->speed_kmh !== null)
                                    <span class="badge badge-{{ $position->isSuspicious() ? 'danger' : 'secondary' }}">
                                        {{ number_format((float) $position->speed_kmh, 1, ',', ' ') }} km/h
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $position->odometer_km !== null ? number_format((float) $position->odometer_km, 1, ',', ' ') . ' km' : '—' }}</td>
                            <td>
                                @if($position->ignition === null)
                                    <span class="text-muted">—</span>
                                @else
                                    <span class="badge badge-{{ $position->ignition ? 'success' : 'secondary' }}">
                                        {{ $position->ignition ? __('Allumé') : __('Éteint') }}
                                    </span>
                                @endif
                            </td>
                            <td class="small">{{ $position->sourceLabel() }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Aucune position télématique enregistrée.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <strong>{{ __('Dernières positions reçues') }}</strong>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Véhicule') }}</th>
                            <th>{{ __('Horodatage') }}</th>
                            <th>{{ __('Coordonnées') }}</th>
                            <th>{{ __('Vitesse') }}</th>
                            <th>{{ __('Compteur') }}</th>
                            <th>{{ __('Source') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentPositions as $position)
                        <tr>
                            <td>{{ $position->vehicle?->plate_number ?? ('#' . $position->vehicle_id) }}</td>
                            <td>{{ $position->recorded_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="small font-monospace">{{ $position->coordinates() }}</td>
                            <td>
                                @if($position->speed_kmh !== null)
                                    <span class="{{ $position->isSuspicious() ? 'text-danger font-weight-bold' : '' }}">
                                        {{ number_format((float) $position->speed_kmh, 1, ',', ' ') }} km/h
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $position->odometer_km !== null ? number_format((float) $position->odometer_km, 1, ',', ' ') . ' km' : '—' }}</td>
                            <td class="small">{{ $position->sourceLabel() }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">{{ __('Aucune position reçue.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

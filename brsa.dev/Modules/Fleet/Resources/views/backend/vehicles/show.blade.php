@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-truck"></i> {{ $vehicle->plate_number }}
                @include('fleet::backend.partials.status-badge', ['status' => $vehicle->status])
            </h4>
            <div class="text-muted">
                {{ $vehicle->code }} · {{ $vehicle->make }} {{ $vehicle->model }} {{ $vehicle->year ? '(' . $vehicle->year . ')' : '' }}
                · {{ $vehicle->vehicle_type?->label() }}
            </div>
        </div>
        <div class="d-flex">
            @can('fleet-vehicle-edit')
            <a href="{{ route('fleet.vehicles.edit', $vehicle) }}" class="btn btn-outline-secondary mr-2"><i class="ti ti-edit"></i> {{ __('Modifier') }}</a>
            @endcan
            <a href="{{ route('fleet.vehicles.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
        </div>
    </div>

    @include('fleet::backend.partials.flashes')

    @if(count($vehicleAlerts))
    <div class="card mb-3 border-danger">
        <div class="card-header text-danger"><strong><i class="ti ti-alert-triangle"></i> {{ __('Alertes documents') }}</strong></div>
        <div class="card-body">
            @foreach($vehicleAlerts as $alert)
                <div class="d-flex justify-content-between border-bottom py-1">
                    <span><span class="badge badge-danger">{{ strtoupper($alert['severity']) }}</span> {{ $alert['message'] }}</span>
                    <span class="text-muted small">{{ $alert['date'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Fiche véhicule') }}</strong></div>
                <div class="card-body row small">
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Immatriculation') }}</span><div class="font-weight-bold">{{ $vehicle->plate_number }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Code') }}</span><div class="font-weight-bold">{{ $vehicle->code }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('VIN / châssis') }}</span><div class="font-weight-bold">{{ $vehicle->vin ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Marque / modèle') }}</span><div class="font-weight-bold">{{ $vehicle->make }} {{ $vehicle->model }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Année') }}</span><div class="font-weight-bold">{{ $vehicle->year ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Type de propriété') }}</span><div class="font-weight-bold">{{ $vehicle->ownership_type?->label() }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Carburant') }}</span><div class="font-weight-bold">{{ $vehicle->fuel_type?->label() }} @if($vehicle->tank_capacity)({{ number_format((float) $vehicle->tank_capacity, 0, ',', ' ') }} L)@endif</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Kilométrage') }}</span><div class="font-weight-bold">{{ number_format((float) $vehicle->odometer, 1, ',', ' ') }} {{ $vehicle->odometer_unit }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Chauffeur principal') }}</span><div class="font-weight-bold">{{ $vehicle->driver?->name ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Entrepôt / site') }}</span><div class="font-weight-bold">{{ $vehicle->warehouse?->name ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Actif lié') }}</span><div class="font-weight-bold">{{ $vehicle->asset?->code ? $vehicle->asset->code . ' · ' . $vehicle->asset->name : '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Acquisition') }}</span><div class="font-weight-bold">{{ $vehicle->acquisition_date?->format('d/m/Y') ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Coût d\'acquisition') }}</span><div class="font-weight-bold">{{ $vehicle->acquisition_cost !== null ? number_format((float) $vehicle->acquisition_cost, 0, ',', ' ') . ' FCFA' : '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Assurance expire') }}</span><div class="font-weight-bold {{ $vehicle->hasValidInsurance() ? '' : 'text-danger' }}">{{ $vehicle->insurance_expires_at?->format('d/m/Y') ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Visite technique expire') }}</span><div class="font-weight-bold {{ $vehicle->hasValidTechnicalVisit() ? '' : 'text-danger' }}">{{ $vehicle->technical_visit_expires_at?->format('d/m/Y') ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Prochain entretien') }}</span><div class="font-weight-bold">
                        {{ $vehicle->next_maintenance_odometer !== null ? number_format((float) $vehicle->next_maintenance_odometer, 0, ',', ' ') . ' km' : '—' }}
                        @if($vehicle->next_maintenance_date) · {{ $vehicle->next_maintenance_date->format('d/m/Y') }} @endif
                    </div></div>
                    @if($vehicle->notes)
                    <div class="col-12"><span class="text-muted">{{ __('Notes') }}</span><div>{{ $vehicle->notes }}</div></div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Coûts et performance') }}</strong></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Carburant') }}</span><span class="font-weight-bold">{{ number_format($stats['fuel'], 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Entretien') }}</span><span class="font-weight-bold">{{ number_format($stats['maintenance'], 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Incidents') }}</span><span class="font-weight-bold">{{ number_format($stats['incidents'], 0, ',', ' ') }} FCFA</span></div>
                    <hr>
                    <div class="d-flex justify-content-between py-1"><span class="font-weight-bold">{{ __('Coût total') }}</span><span class="font-weight-bold">{{ number_format($stats['total'], 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Distance couverte') }}</span><span>{{ number_format($stats['distance'], 0, ',', ' ') }} {{ $vehicle->odometer_unit }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Coût au km') }}</span><span>{{ $stats['cost_per_km'] !== null ? number_format($stats['cost_per_km'], 2, ',', ' ') . ' FCFA' : '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Consommation') }}</span><span>{{ $stats['consumption'] !== null ? number_format($stats['consumption'], 2, ',', ' ') . ' L/100 km' : '—' }}</span></div>
                </div>
            </div>
        </div>

        {{-- Affectations --}}
        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Dernières affectations') }}</strong>
                    @can('fleet-assignment-manage')
                    <a href="{{ route('fleet.assignments.index') }}" class="small">{{ __('Gérer') }}</a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>{{ __('Début') }}</th><th>{{ __('Chauffeur') }}</th><th>{{ __('Projet') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                            <tbody>
                            @forelse($assignments as $assignment)
                                <tr>
                                    <td>{{ $assignment->assigned_from?->format('d/m/Y') }}</td>
                                    <td>{{ $assignment->driver?->name ?: '—' }}</td>
                                    <td>{{ $assignment->project?->title ?: '—' }}</td>
                                    <td>@include('fleet::backend.partials.status-badge', ['status' => $assignment->status])</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">{{ __('Aucune affectation.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Carburant --}}
        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Derniers pleins') }}</strong>
                    @can('fleet-fuel-manage')
                    <a href="{{ route('fleet.fuel.index', ['vehicle_id' => $vehicle->id]) }}" class="small">{{ __('Gérer') }}</a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Litres') }}</th><th>{{ __('Montant') }}</th><th>{{ __('Km') }}</th></tr></thead>
                            <tbody>
                            @forelse($fuelLogs as $log)
                                <tr>
                                    <td>{{ $log->fueled_at?->format('d/m/Y') }} @if($log->is_full_tank)<span class="badge badge-success">{{ __('Plein') }}</span>@endif</td>
                                    <td>{{ number_format((float) $log->liters, 2, ',', ' ') }}</td>
                                    <td>{{ number_format((float) $log->total_amount, 0, ',', ' ') }}</td>
                                    <td>{{ number_format((float) $log->odometer, 0, ',', ' ') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">{{ __('Aucun plein enregistré.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Entretiens --}}
        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Derniers entretiens') }}</strong>
                    @can('fleet-maintenance-view')
                    <a href="{{ route('fleet.maintenance.index', ['vehicle_id' => $vehicle->id]) }}" class="small">{{ __('Gérer') }}</a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Type') }}</th><th>{{ __('Statut') }}</th><th class="text-right">{{ __('Coût') }}</th></tr></thead>
                            <tbody>
                            @forelse($maintenanceOrders as $order)
                                <tr>
                                    <td>
                                        @can('fleet-maintenance-view')
                                        <a href="{{ route('fleet.maintenance.show', $order) }}">{{ $order->code }}</a>
                                        @else
                                        {{ $order->code }}
                                        @endcan
                                    </td>
                                    <td>{{ $order->typeLabel() }}</td>
                                    <td>@include('fleet::backend.partials.status-badge', ['status' => $order->status])</td>
                                    <td class="text-right">{{ number_format((float) $order->total_cost, 0, ',', ' ') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">{{ __('Aucun entretien.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Incidents --}}
        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Incidents') }}</strong>
                    @can('fleet-incident-manage')
                    <a href="{{ route('fleet.incidents.index', ['vehicle_id' => $vehicle->id]) }}" class="small">{{ __('Gérer') }}</a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Gravité') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                            <tbody>
                            @forelse($incidents as $incident)
                                <tr>
                                    <td>{{ $incident->incident_at?->format('d/m/Y') }}</td>
                                    <td>{{ $incident->typeLabel() }}</td>
                                    <td>{{ $incident->severityLabel() }}</td>
                                    <td>@include('fleet::backend.partials.status-badge', ['status' => $incident->status])</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">{{ __('Aucun incident.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Relevés kilométriques --}}
        <div class="col-lg-8 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Relevés kilométriques') }}</strong></div>
                <div class="card-body">
                    @if($odometerLogs->count())
                    @php $maxOdo = max(1, (float) $odometerLogs->max('odometer')); @endphp
                    <div class="mb-3">
                        <div class="text-muted small mb-1">{{ __('Courbe des derniers relevés') }}</div>
                        @foreach($odometerLogs->sortBy('reading_date') as $log)
                            <div class="d-flex align-items-center mb-1">
                                <small class="text-muted mr-2" style="width: 80px;">{{ $log->reading_date?->format('d/m/Y') }}</small>
                                <div class="progress flex-grow-1" style="height: 6px;">
                                    <div class="progress-bar" style="width: {{ round((float) $log->odometer / $maxOdo * 100) }}%"></div>
                                </div>
                                <small class="ml-2" style="width: 90px; text-align: right;">{{ number_format((float) $log->odometer, 0, ',', ' ') }}</small>
                            </div>
                        @endforeach
                    </div>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Kilométrage') }}</th><th>{{ __('Source') }}</th><th>{{ __('Auteur') }}</th><th>{{ __('Notes') }}</th></tr></thead>
                            <tbody>
                            @forelse($odometerLogs as $log)
                                <tr>
                                    <td>{{ $log->reading_date?->format('d/m/Y') }}</td>
                                    <td class="font-weight-bold">{{ number_format((float) $log->odometer, 1, ',', ' ') }}</td>
                                    <td>@include('fleet::backend.partials.status-badge', ['status' => $log->source])</td>
                                    <td>{{ $log->recorder?->name ?: '—' }}</td>
                                    <td class="small text-muted">{{ $log->notes ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">{{ __('Aucun relevé.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Nouveau relevé') }}</strong></div>
                <div class="card-body">
                    @can('fleet-vehicle-edit')
                    <form action="{{ route('fleet.vehicles.odometer.store', $vehicle) }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label class="form-label">{{ __('Kilométrage') }} *</label>
                            <input type="number" step="0.1" min="0" name="odometer" required class="form-control" value="{{ old('odometer', $vehicle->odometer) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('Date du relevé') }}</label>
                            <input type="date" name="reading_date" class="form-control" value="{{ old('reading_date', now()->format('Y-m-d')) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('Notes / motif') }}</label>
                            <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                        </div>
                        <div class="custom-control custom-checkbox mb-2">
                            <input type="checkbox" class="custom-control-input" id="correction" name="correction" value="1" @checked(old('correction'))>
                            <label class="custom-control-label" for="correction">{{ __('Correction tracée (motif obligatoire)') }}</label>
                        </div>
                        <button class="btn btn-info btn-block"><i class="ti ti-device-floppy"></i> {{ __('Enregistrer le relevé') }}</button>
                    </form>
                    @else
                    <p class="text-muted mb-0">{{ __('Vous n\'avez pas la permission de saisir un relevé.') }}</p>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-truck"></i> {{ __('Tableau de bord flotte') }}</h4>
            <small class="text-muted">{{ __('Parc, alertes documents, entretiens et coûts') }}</small>
        </div>
        @can('fleet-vehicle-create')
        <a href="{{ route('fleet.vehicles.create') }}" class="btn btn-info">
            <i class="ti ti-plus"></i> {{ __('Nouveau véhicule') }}
        </a>
        @endcan
    </div>

    @include('fleet::backend.partials.flashes')

    <div class="row">
        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Parc total') }}</div>
                    <div class="h3 mb-0 font-weight-bold">{{ $totalVehicles }}</div>
                    <div class="small text-muted">{{ __('véhicules enregistrés') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Disponibles') }}</div>
                    <div class="h3 mb-0 font-weight-bold text-success">{{ $statusCounts['available'] ?? 0 }}</div>
                    <div class="small text-muted">{{ __('prêts à être affectés') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Affectés') }}</div>
                    <div class="h3 mb-0 font-weight-bold text-info">{{ $statusCounts['assigned'] ?? 0 }}</div>
                    <div class="small text-muted">{{ __('en mission actuellement') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Maintenance / hors service') }}</div>
                    <div class="h3 mb-0 font-weight-bold text-warning">{{ ($statusCounts['maintenance'] ?? 0) + ($statusCounts['out_of_service'] ?? 0) }}</div>
                    <div class="small text-muted">{{ __('immobilisés') }}</div>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Coût du mois') }}</div>
                    <div class="h4 mb-0 font-weight-bold">{{ number_format($fuelMonth + $maintenanceMonth + $incidentMonth, 0, ',', ' ') }} FCFA</div>
                    <div class="small text-muted">
                        {{ __('Carburant') }} : {{ number_format($fuelMonth, 0, ',', ' ') }} ·
                        {{ __('Entretien') }} : {{ number_format($maintenanceMonth, 0, ',', ' ') }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Incidents ouverts') }}</div>
                    <div class="h3 mb-0 font-weight-bold text-danger">{{ $openIncidents }}</div>
                    <div class="small text-muted">{{ __('à traiter') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Entretiens en cours') }}</div>
                    <div class="h3 mb-0 font-weight-bold text-primary">{{ $openOrders }}</div>
                    <div class="small text-muted">{{ __('demandés, planifiés ou en cours') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Consommation moyenne') }}</div>
                    <div class="h3 mb-0 font-weight-bold">{{ $averageConsumption !== null ? number_format($averageConsumption, 2, ',', ' ') : '—' }}</div>
                    <div class="small text-muted">{{ __('L / 100 km (pleins complets)') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7 mb-3">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Alertes flotte') }}</strong>
                    <span class="badge badge-danger">{{ count($alertItems) }}</span>
                </div>
                <div class="card-body" style="max-height: 380px; overflow-y: auto;">
                    @php
                        $severityColors = ['expired' => 'danger', 'critical' => 'danger', 'warning' => 'warning', 'info' => 'info'];
                    @endphp
                    @forelse($alertItems as $alert)
                        <div class="d-flex justify-content-between align-items-start border-bottom py-2">
                            <div class="mr-2">
                                <span class="badge badge-{{ $severityColors[$alert['severity']] ?? 'secondary' }}">{{ strtoupper($alert['severity']) }}</span>
                                <span class="font-weight-bold">{{ $alert['label'] }}</span>
                                <span class="text-muted">· {{ $alert['subject'] }}</span>
                                <div class="small text-muted">{{ $alert['message'] }}</div>
                            </div>
                            @if($alert['url'])
                                <a href="{{ $alert['url'] }}" class="btn btn-sm btn-outline-secondary"><i class="ti ti-arrow-right"></i></a>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">{{ __('Aucune alerte : documents, permis et entretiens à jour.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-5 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Répartition du parc') }}</strong></div>
                <div class="card-body">
                    @foreach(\Modules\Fleet\Enums\VehicleStatus::cases() as $status)
                        @php $count = $statusCounts[$status->value] ?? 0; @endphp
                        <div class="d-flex justify-content-between mb-1">
                            <span><span class="badge badge-{{ $status->color() }}">{{ $status->label() }}</span></span>
                            <span class="font-weight-bold">{{ $count }}</span>
                        </div>
                        <div class="progress mb-2" style="height: 8px;">
                            <div class="progress-bar bg-{{ $status->color() }}" style="width: {{ $totalVehicles > 0 ? round($count / $totalVehicles * 100) : 0 }}%"></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Derniers entretiens') }}</strong>
                    @can('fleet-maintenance-view')
                    <a href="{{ route('fleet.maintenance.index') }}" class="small">{{ __('Tout voir') }}</a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Véhicule') }}</th><th>{{ __('Statut') }}</th><th class="text-right">{{ __('Coût') }}</th></tr></thead>
                            <tbody>
                            @forelse($recentOrders as $order)
                                <tr>
                                    <td>
                                        @can('fleet-maintenance-view')
                                        <a href="{{ route('fleet.maintenance.show', $order) }}">{{ $order->code }}</a>
                                        @else
                                        {{ $order->code }}
                                        @endcan
                                    </td>
                                    <td>{{ $order->vehicle?->plate_number ?: '—' }}</td>
                                    <td>@include('fleet::backend.partials.status-badge', ['status' => $order->status])</td>
                                    <td class="text-right">{{ number_format((float) $order->total_cost, 0, ',', ' ') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">{{ __('Aucun entretien enregistré.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Derniers incidents') }}</strong>
                    @can('fleet-incident-manage')
                    <a href="{{ route('fleet.incidents.index') }}" class="small">{{ __('Tout voir') }}</a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Véhicule') }}</th><th>{{ __('Type') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                            <tbody>
                            @forelse($recentIncidents as $incident)
                                <tr>
                                    <td>{{ $incident->incident_at?->format('d/m/Y') }}</td>
                                    <td>{{ $incident->vehicle?->plate_number ?: '—' }}</td>
                                    <td>{{ $incident->typeLabel() }}</td>
                                    <td>@include('fleet::backend.partials.status-badge', ['status' => $incident->status])</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">{{ __('Aucun incident enregistré.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

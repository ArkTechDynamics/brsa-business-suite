@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-gas-station"></i> {{ __('Rapport de consommation') }}</h4>
            <small class="text-muted">{{ __('L / 100 km calculé entre deux pleins complets (R-FLT-05)') }}</small>
        </div>
        @can('fleet-report-view')
        <a href="{{ route('fleet.reports.costs') }}" class="btn btn-outline-secondary"><i class="ti ti-report-money"></i> {{ __('Rapport des coûts') }}</a>
        @endcan
    </div>

    @include('fleet::backend.partials.flashes')

    <div class="row mb-3">
        <div class="col-md-4"><div class="card"><div class="card-body">
            <div class="text-muted small">{{ __('Consommation moyenne du parc') }}</div>
            <div class="h3 mb-0 font-weight-bold">{{ $average !== null ? number_format($average, 2, ',', ' ') : '—' }} <small class="text-muted">L/100 km</small></div>
        </div></div></div>
        <div class="col-md-4"><div class="card"><div class="card-body">
            <div class="text-muted small">{{ __('Seuil d\'alerte') }}</div>
            <div class="h3 mb-0 font-weight-bold">+{{ $threshold }} %</div>
            <div class="small text-muted">{{ __('au-dessus de la moyenne') }}</div>
        </div></div></div>
        <div class="col-md-4"><div class="card"><div class="card-body">
            <div class="text-muted small">{{ __('Véhicules suivis') }}</div>
            <div class="h3 mb-0 font-weight-bold">{{ $rows->count() }}</div>
            <div class="small text-muted">{{ __('avec au moins un plein') }}</div>
        </div></div></div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Véhicule') }}</th>
                            <th>{{ __('Carburant') }}</th>
                            <th class="text-right">{{ __('Consommation') }}</th>
                            <th>{{ __('Vs moyenne') }}</th>
                            <th class="text-right">{{ __('Litres') }}</th>
                            <th class="text-right">{{ __('Km (pleins complets)') }}</th>
                            <th class="text-right">{{ __('Montant') }}</th>
                            <th>{{ __('Dernier plein') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                        @php
                            $isAbnormal = $average && $row['consumption'] !== null && $row['consumption'] > $average * (1 + $threshold / 100);
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('fleet.vehicles.show', $row['vehicle']) }}" class="font-weight-bold">{{ $row['vehicle']->plate_number }}</a>
                                <div class="text-muted small">{{ $row['vehicle']->code }}</div>
                            </td>
                            <td>{{ $row['vehicle']->fuel_type?->label() }}</td>
                            <td class="text-right font-weight-bold">
                                {{ $row['consumption'] !== null ? number_format($row['consumption'], 2, ',', ' ') : '—' }}
                            </td>
                            <td>
                                @if($row['consumption'] === null)
                                    <span class="text-muted small">{{ __('Données insuffisantes') }}</span>
                                @elseif($isAbnormal)
                                    <span class="badge badge-danger">{{ __('Anormal') }} (+{{ $threshold }} %)</span>
                                @elseif($average)
                                    <span class="badge badge-success">{{ __('Normal') }}</span>
                                @else
                                    <span class="badge badge-secondary">—</span>
                                @endif
                            </td>
                            <td class="text-right">{{ number_format($row['liters'], 2, ',', ' ') }}</td>
                            <td class="text-right">{{ number_format($row['km'], 0, ',', ' ') }}</td>
                            <td class="text-right">{{ number_format($row['amount'], 0, ',', ' ') }}</td>
                            <td>{{ $row['last_fill']?->format('d/m/Y') ?: '—' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucune donnée de carburant.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

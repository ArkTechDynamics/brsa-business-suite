@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-report-money"></i> {{ __('Rapport des coûts') }}</h4>
            <small class="text-muted">{{ __('Coût par véhicule sur la période') }}</small>
        </div>
        @can('fleet-report-view')
        <a href="{{ route('fleet.reports.consumption') }}" class="btn btn-outline-secondary"><i class="ti ti-gas-station"></i> {{ __('Rapport consommation') }}</a>
        @endcan
    </div>

    @include('fleet::backend.partials.flashes')

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row">
                <div class="col-md-4 mb-2">
                    <label class="form-label">{{ __('Du') }}</label>
                    <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control">
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label">{{ __('Au') }}</label>
                    <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control">
                </div>
                <div class="col-md-2 d-flex align-items-end mb-2">
                    <button class="btn btn-secondary btn-block" type="submit"><i class="ti ti-filter"></i> {{ __('Appliquer') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-3"><div class="card"><div class="card-body">
            <div class="text-muted small">{{ __('Carburant') }}</div>
            <div class="h4 mb-0 font-weight-bold">{{ number_format($totals['fuel'], 0, ',', ' ') }} FCFA</div>
        </div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body">
            <div class="text-muted small">{{ __('Entretien') }}</div>
            <div class="h4 mb-0 font-weight-bold">{{ number_format($totals['maintenance'], 0, ',', ' ') }} FCFA</div>
        </div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body">
            <div class="text-muted small">{{ __('Incidents') }}</div>
            <div class="h4 mb-0 font-weight-bold">{{ number_format($totals['incidents'], 0, ',', ' ') }} FCFA</div>
        </div></div></div>
        <div class="col-md-3"><div class="card border-primary"><div class="card-body">
            <div class="text-muted small">{{ __('Total période') }}</div>
            <div class="h4 mb-0 font-weight-bold">{{ number_format($totals['grand'], 0, ',', ' ') }} FCFA</div>
        </div></div></div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Véhicule') }}</th>
                            <th>{{ __('Chauffeur') }}</th>
                            <th class="text-right">{{ __('Carburant') }}</th>
                            <th class="text-right">{{ __('Entretien') }}</th>
                            <th class="text-right">{{ __('Incidents') }}</th>
                            <th class="text-right">{{ __('Total période') }}</th>
                            <th class="text-right">{{ __('Coût / km (global)') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vehicles as $vehicle)
                        @php
                            $rowTotal = (float) $vehicle->period_fuel_total + (float) $vehicle->period_maintenance_total + (float) $vehicle->period_incident_total;
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('fleet.vehicles.show', $vehicle) }}" class="font-weight-bold">{{ $vehicle->plate_number }}</a>
                                <div class="text-muted small">{{ $vehicle->code }} · {{ $vehicle->make }} {{ $vehicle->model }}</div>
                            </td>
                            <td>{{ $vehicle->driver?->name ?: '—' }}</td>
                            <td class="text-right">{{ number_format((float) $vehicle->period_fuel_total, 0, ',', ' ') }}</td>
                            <td class="text-right">{{ number_format((float) $vehicle->period_maintenance_total, 0, ',', ' ') }}</td>
                            <td class="text-right">{{ number_format((float) $vehicle->period_incident_total, 0, ',', ' ') }}</td>
                            <td class="text-right font-weight-bold">{{ number_format($rowTotal, 0, ',', ' ') }}</td>
                            <td class="text-right">{{ $vehicle->costPerKm() !== null ? number_format($vehicle->costPerKm(), 2, ',', ' ') : '—' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Aucun véhicule.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="text-muted small mb-0">{{ __('Le coût au km global est calculé sur la distance totale couverte par le véhicule (carburant + entretien + incidents).') }}</p>
        </div>
    </div>
</section>
@endsection

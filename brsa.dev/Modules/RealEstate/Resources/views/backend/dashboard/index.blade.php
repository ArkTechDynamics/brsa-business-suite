@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-building-community"></i> {{ __('Tableau de bord immobilier') }}</h4>
            <small class="text-muted">{{ __('Patrimoine, mandats, baux et loyers') }}</small>
        </div>
        <div class="d-flex gap-2">
            @can('realestate-lease-create')
            <a href="{{ route('realestate.leases.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouveau bail') }}</a>
            @endcan
            @can('realestate-property-create')
            <a href="{{ route('realestate.properties.create') }}" class="btn btn-outline-primary"><i class="ti ti-building"></i> {{ __('Nouveau bien') }}</a>
            @endcan
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6 col-xl-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Taux d\'occupation') }}</div>
                <div class="h3 mb-1">{{ $occupationRate }} %</div>
                <div class="text-muted small">{{ $unitsRented }} / {{ $unitsTotal }} {{ __('lots loués') }}</div>
            </div></div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Taux d\'encaissement (mois)') }}</div>
                <div class="h3 mb-1">{{ $collectionRate }} %</div>
                <div class="text-muted small">{{ number_format($collectedAmount, 0, ',', ' ') }} / {{ number_format($issuedAmount, 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Impayés') }}</div>
                <div class="h3 mb-1 text-danger">{{ number_format($receivables, 0, ',', ' ') }} FCFA</div>
                <div class="text-muted small">{{ __('Factures émises non soldées') }}</div>
            </div></div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Commissions du mois') }}</div>
                <div class="h3 mb-1">{{ number_format($commissionsMonth, 0, ',', ' ') }} FCFA</div>
                <div class="text-muted small">{{ $activeMandates }} {{ __('mandats actifs') }}</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between">
                    <strong>{{ __('Prochaines échéances') }}</strong>
                    <span class="badge bg-warning">{{ $renewalsDue }} {{ __('baux à renouveler') }}</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>{{ __('Échéance') }}</th><th>{{ __('Bail / lot') }}</th><th>{{ __('Locataire') }}</th><th class="text-end">{{ __('Montant') }}</th></tr></thead>
                            <tbody>
                            @forelse($upcomingSchedules as $schedule)
                                <tr>
                                    <td>{{ $schedule->due_date?->format('d/m/Y') }}</td>
                                    <td>
                                        <a href="{{ route('realestate.leases.show', $schedule->lease_id) }}">{{ $schedule->lease?->code }}</a>
                                        <div class="text-muted small">{{ $schedule->lease?->unit?->name }}</div>
                                    </td>
                                    <td>{{ $schedule->lease?->tenant?->displayName() ?: '—' }}</td>
                                    <td class="text-end">{{ number_format((float) $schedule->total_amount, 0, ',', ' ') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">{{ __('Aucune échéance à venir.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Derniers encaissements') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        @forelse($recentPayments as $payment)
                            <li class="d-flex justify-content-between border-bottom py-2">
                                <div>
                                    <div class="fw-semibold">{{ $payment->invoice?->code }}</div>
                                    <small class="text-muted">{{ $payment->invoice?->lease?->tenant?->displayName() }} · {{ $payment->payment_date?->format('d/m/Y') }}</small>
                                </div>
                                <span class="fw-semibold">{{ number_format((float) $payment->amount, 0, ',', ' ') }} FCFA</span>
                            </li>
                        @empty
                            <li class="text-muted text-center py-3">{{ __('Aucun encaissement enregistré.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div><i class="ti ti-tool"></i> {{ __('Demandes de maintenance ouvertes') }} : <strong>{{ $openMaintenance }}</strong></div>
                    @can('realestate-maintenance-manage')
                    <a href="{{ route('realestate.maintenance.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Voir la maintenance') }}</a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

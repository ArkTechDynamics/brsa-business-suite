@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-building"></i> {{ __('Tableau de bord BTP') }}</h4>
            <small class="text-muted">{{ __('Chantiers, avancement, marge et situations de travaux') }}</small>
        </div>
        @can('construction-site-create')
        <a href="{{ route('construction.sites.create') }}" class="btn btn-info">
            <i class="ti ti-plus"></i> {{ __('Nouveau chantier') }}
        </a>
        @endcan
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Chantiers actifs') }}</div>
                <div class="h3 mb-0">{{ $active_sites }} <small class="text-muted h6">/ {{ $total_sites }}</small></div>
                <div class="small text-muted">{{ __('Avancement physique moyen') }} : {{ number_format($average_progress, 1, ',', ' ') }} %</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Montant des contrats') }}</div>
                <div class="h5 mb-0">{{ number_format($total_contract, 0, ',', ' ') }} FCFA</div>
                <div class="small text-muted">{{ __('Budget de référence') }} : {{ number_format($total_budget, 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Coûts réels enregistrés') }}</div>
                <div class="h5 mb-0">{{ number_format($total_actual_cost, 0, ',', ' ') }} FCFA</div>
                <div class="small text-muted">{{ __('Chantiers en dépassement') }} : {{ $over_budget_sites }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Retenues de garantie') }}</div>
                <div class="h5 mb-0">{{ number_format($retention_held, 0, ',', ' ') }} FCFA</div>
                <div class="small text-muted">{{ __('Situations à certifier') }} : {{ $statements_to_certify }}</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card h-100"><div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">{{ __('Réserves ouvertes') }}</div>
                    <div class="h4 mb-0">{{ $open_reserves }}</div>
                    <div class="small text-danger">{{ $blocking_reserves }} {{ __('bloquante(s)') }}</div>
                </div>
                @can('construction-reserve-manage')
                <i class="ti ti-alert-triangle h1 text-warning mb-0"></i>
                @endcan
            </div></div>
        </div>
        <div class="col-md-6">
            <div class="card h-100"><div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">{{ __('Situations en attente de certification') }}</div>
                    <div class="h4 mb-0">{{ $statements_to_certify }}</div>
                    <div class="small text-muted">{{ __('Approbation puis certification comptable') }}</div>
                </div>
                <i class="ti ti-receipt h1 text-info mb-0"></i>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Chantiers actifs') }}</strong>
                    <a href="{{ route('construction.sites.index') }}" class="btn btn-sm btn-light">{{ __('Tous les chantiers') }}</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead><tr>
                                <th>{{ __('Code') }}</th>
                                <th>{{ __('Chantier') }}</th>
                                <th>{{ __('Client') }}</th>
                                <th>{{ __('Statut') }}</th>
                                <th class="text-end">{{ __('Contrat') }}</th>
                            </tr></thead>
                            <tbody>
                            @forelse($active_sites_list as $site)
                                <tr>
                                    <td><a href="{{ route('construction.sites.show', $site) }}">{{ $site->code }}</a></td>
                                    <td>{{ $site->name }}</td>
                                    <td>{{ $site->customer?->company_name ?: $site->customer?->name ?: '—' }}</td>
                                    <td><span class="badge bg-{{ $site->status?->color() ?? 'secondary' }}">{{ $site->statusLabel() }}</span></td>
                                    <td class="text-end">{{ number_format((float) $site->contract_amount, 0, ',', ' ') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">{{ __('Aucun chantier actif.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Dernières situations') }}</strong></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr>
                                <th>{{ __('Référence') }}</th>
                                <th>{{ __('Chantier') }}</th>
                                <th>{{ __('Statut') }}</th>
                                <th class="text-end">{{ __('Net à payer') }}</th>
                            </tr></thead>
                            <tbody>
                            @forelse($recent_statements as $statement)
                                <tr>
                                    <td><a href="{{ route('construction.statements.show', $statement) }}">{{ $statement->code }}</a></td>
                                    <td>{{ $statement->site?->code }}</td>
                                    <td><span class="badge bg-{{ $statement->status?->color() ?? 'secondary' }}">{{ $statement->statusLabel() }}</span></td>
                                    <td class="text-end">{{ number_format((float) $statement->total_due, 0, ',', ' ') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">{{ __('Aucune situation enregistrée.') }}</td></tr>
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

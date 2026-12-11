@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-chart-funnel"></i> {{ __('Rapports CRM') }}</h4>
            <small class="text-muted">{{ __('Performance commerciale et conversion') }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('crm.reports.pipeline') }}" class="btn btn-outline-secondary"><i class="ti ti-chart-bar"></i> {{ __('Rapport pipeline') }}</a>
            <a href="{{ route('crm.reports.conversion') }}" class="btn btn-outline-secondary"><i class="ti ti-filter"></i> {{ __('Rapport conversion') }}</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-2"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">{{ __('Affaires gagnées') }}</div><div class="h5 mb-0">{{ $stats['won_count'] }}</div>
        </div></div></div>
        <div class="col-6 col-xl-2"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">{{ __('Affaires perdues') }}</div><div class="h5 mb-0">{{ $stats['lost_count'] }}</div>
        </div></div></div>
        <div class="col-6 col-xl-2"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">{{ __('Win rate') }}</div><div class="h5 mb-0">{{ $stats['win_rate'] }} %</div>
        </div></div></div>
        <div class="col-6 col-xl-2"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">{{ __('Montant moyen gagné') }}</div><div class="h5 mb-0">{{ number_format($stats['avg_won'], 0, ',', ' ') }}</div>
        </div></div></div>
        <div class="col-6 col-xl-2"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">{{ __('Cycle moyen (jours)') }}</div><div class="h5 mb-0">{{ $stats['avg_cycle_days'] }}</div>
        </div></div></div>
        <div class="col-6 col-xl-2"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">{{ __('Pipeline ouvert') }}</div><div class="h5 mb-0">{{ number_format($stats['open_amount'], 0, ',', ' ') }}</div>
        </div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Performance par commercial') }}</strong></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 align-middle">
                            <thead><tr>
                                <th>{{ __('Commercial') }}</th><th class="text-end">{{ __('Ouvertes') }}</th>
                                <th class="text-end">{{ __('Montant ouvert') }}</th><th class="text-end">{{ __('Gagnées') }}</th>
                                <th class="text-end">{{ __('CA gagné') }}</th><th class="text-end">{{ __('Perdues') }}</th>
                            </tr></thead>
                            <tbody>
                            @forelse($byOwner as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row['owner']->name }}</td>
                                    <td class="text-end">{{ $row['open_count'] }}</td>
                                    <td class="text-end">{{ number_format($row['open_amount'], 0, ',', ' ') }}</td>
                                    <td class="text-end">{{ $row['won_count'] }}</td>
                                    <td class="text-end">{{ number_format($row['won_amount'], 0, ',', ' ') }}</td>
                                    <td class="text-end">{{ $row['lost_count'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">{{ __('Aucune donnée.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Performance par source') }}</strong></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 align-middle">
                            <thead><tr>
                                <th>{{ __('Source') }}</th><th class="text-end">{{ __('Prospects') }}</th>
                                <th class="text-end">{{ __('Convertis') }}</th><th class="text-end">{{ __('CA gagné') }}</th>
                            </tr></thead>
                            <tbody>
                            @forelse($sources as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row['source']->name }}</td>
                                    <td class="text-end">{{ $row['leads'] }}</td>
                                    <td class="text-end">{{ $row['converted'] }}</td>
                                    <td class="text-end">{{ number_format($row['won_amount'], 0, ',', ' ') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">{{ __('Aucune source.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header"><strong>{{ __('Motifs de perte') }}</strong></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 align-middle">
                            <thead><tr><th>{{ __('Motif') }}</th><th class="text-end">{{ __('Opportunités perdues') }}</th></tr></thead>
                            <tbody>
                            @forelse($lostReasons as $reason)
                                <tr>
                                    <td>{{ $reason->name }}</td>
                                    <td class="text-end">{{ $reason->opportunities_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted py-3">{{ __('Aucun motif.') }}</td></tr>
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

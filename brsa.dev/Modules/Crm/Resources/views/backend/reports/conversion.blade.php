@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-filter"></i> {{ __('Rapport de conversion') }}</h4>
            <small class="text-muted">{{ __('Entonnoir des prospects et affaires gagnées') }}</small>
        </div>
        <a href="{{ route('crm.reports.index') }}" class="btn btn-light">{{ __('Retour aux rapports') }}</a>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">{{ __('Prospects créés') }}</div><div class="h4 mb-0">{{ $stats['total_leads'] }}</div>
        </div></div></div>
        <div class="col-md-4"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">{{ __('Prospects convertis') }}</div><div class="h4 mb-0">{{ $stats['converted'] }}</div>
        </div></div></div>
        <div class="col-md-4"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">{{ __('Taux de conversion') }}</div><div class="h4 mb-0">{{ $stats['conversion_rate'] }} %</div>
        </div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Entonnoir des prospects') }}</strong></div>
                <div class="card-body">
                    @foreach($statuses as $row)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold">{{ $row['status']->label() }}</span>
                                <span>{{ $row['count'] }} · {{ $row['ratio'] }} %</span>
                            </div>
                            <div class="progress" style="height:12px">
                                <div class="progress-bar bg-{{ $row['status']->color() }}" style="width: {{ $row['ratio'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Affaires gagnées par mois') }}</strong></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 align-middle">
                            <thead><tr><th>{{ __('Mois') }}</th><th class="text-end">{{ __('Gagnées') }}</th><th class="text-end">{{ __('Montant XOF') }}</th></tr></thead>
                            <tbody>
                            @forelse($wonByMonth as $month => $row)
                                <tr>
                                    <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('m/Y') }}</td>
                                    <td class="text-end">{{ $row['count'] }}</td>
                                    <td class="text-end">{{ number_format($row['amount'], 0, ',', ' ') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">{{ __('Aucune affaire gagnée sur les 6 derniers mois.') }}</td></tr>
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

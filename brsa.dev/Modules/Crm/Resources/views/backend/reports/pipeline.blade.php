@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-chart-bar"></i> {{ __('Rapport pipeline') }}</h4>
            <small class="text-muted">{{ __('Montants par étape et valeur pondérée') }}</small>
        </div>
        <a href="{{ route('crm.reports.index') }}" class="btn btn-light">{{ __('Retour aux rapports') }}</a>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr>
                        <th>{{ __('Pipeline') }}</th><th>{{ __('Étape') }}</th><th>{{ __('Type') }}</th>
                        <th class="text-end">{{ __('Probabilité') }}</th><th class="text-end">{{ __('Affaires') }}</th>
                        <th class="text-end">{{ __('Ouvertes') }}</th><th class="text-end">{{ __('Montant ouvert') }}</th>
                        <th class="text-end">{{ __('Valeur pondérée') }}</th>
                    </tr></thead>
                    <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row['stage']->pipeline?->name ?: '—' }}</td>
                            <td class="fw-semibold">
                                <span class="d-inline-block rounded-circle mr-1" style="width:10px;height:10px;background:{{ $row['stage']->color ?: '#0d6efd' }}"></span>
                                {{ $row['stage']->name }}
                            </td>
                            <td><span class="badge bg-light text-dark">{{ $row['stage']->typeLabel() }}</span></td>
                            <td class="text-end">{{ $row['stage']->probability }} %</td>
                            <td class="text-end">{{ $row['count'] }}</td>
                            <td class="text-end">{{ $row['open_count'] }}</td>
                            <td class="text-end">{{ number_format($row['amount'], 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format($row['weighted'], 0, ',', ' ') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucune étape configurée.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

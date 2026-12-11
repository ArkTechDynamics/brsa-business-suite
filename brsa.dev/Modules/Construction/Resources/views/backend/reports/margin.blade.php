@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-chart-line"></i> {{ __('Marge par chantier') }}</h4>
            <small class="text-muted">{{ __('Marge prévisionnelle et marge réelle par chantier') }}</small>
        </div>
        <a href="{{ route('construction.dashboard') }}" class="btn btn-light">{{ __('Tableau de bord') }}</a>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr>
                    <th>{{ __('Chantier') }}</th>
                    <th class="text-end">{{ __('Contrat + avenants') }}</th>
                    <th class="text-end">{{ __('Budget') }}</th>
                    <th class="text-end">{{ __('Engagé') }}</th>
                    <th class="text-end">{{ __('Coûts réels') }}</th>
                    <th class="text-end">{{ __('Certifié HT') }}</th>
                    <th class="text-end">{{ __('Marge prév.') }}</th>
                    <th class="text-end">{{ __('Marge réelle') }}</th>
                    <th class="text-end">{{ __('Écart budget/réel') }}</th>
                </tr></thead>
                <tbody>
                @forelse($rows as $row)
                    @php $s = $row['summary']; $site = $row['site']; @endphp
                    <tr>
                        <td>
                            <a href="{{ route('construction.sites.show', $site) }}" class="fw-semibold">{{ $site->code }}</a>
                            <div class="text-muted small">{{ $site->name }}</div>
                        </td>
                        <td class="text-end">{{ number_format($s['ceiling'], 0, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format($s['budget'], 0, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format($s['committed'], 0, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format($s['actual'], 0, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format($s['certified'], 0, ',', ' ') }}</td>
                        <td class="text-end fw-semibold {{ $s['forecast_margin'] < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($s['forecast_margin'], 0, ',', ' ') }}</td>
                        <td class="text-end fw-semibold {{ $s['actual_margin'] < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($s['actual_margin'], 0, ',', ' ') }}</td>
                        <td class="text-end {{ $s['budget_variance'] > 0 ? 'text-danger' : '' }}">{{ number_format($s['budget_variance'], 0, ',', ' ') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">{{ __('Aucun chantier.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection

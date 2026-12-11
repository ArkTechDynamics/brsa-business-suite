@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-chart-bar"></i> {{ __('Avancement des chantiers') }}</h4>
            <small class="text-muted">{{ __('Avancement physique, financier et budgétaire') }}</small>
        </div>
        <a href="{{ route('construction.dashboard') }}" class="btn btn-light">{{ __('Tableau de bord') }}</a>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr>
                    <th>{{ __('Chantier') }}</th>
                    <th>{{ __('Statut') }}</th>
                    <th style="min-width:160px">{{ __('Physique') }}</th>
                    <th style="min-width:160px">{{ __('Financier') }}</th>
                    <th style="min-width:160px">{{ __('Budget consommé') }}</th>
                </tr></thead>
                <tbody>
                @forelse($rows as $row)
                    @php $site = $row['site']; @endphp
                    <tr>
                        <td>
                            <a href="{{ route('construction.sites.show', $site) }}" class="fw-semibold">{{ $site->code }}</a>
                            <div class="text-muted small">{{ $site->name }}</div>
                        </td>
                        <td><span class="badge bg-{{ $site->status?->color() ?? 'secondary' }}">{{ $site->statusLabel() }}</span></td>
                        @foreach(['physical' => 'bg-primary', 'financial' => 'bg-success', 'budget' => 'bg-warning'] as $key => $color)
                            <td>
                                <div class="progress" style="height:8px"><div class="progress-bar {{ $color }}" style="width: {{ min(100, (float) $row[$key]) }}%"></div></div>
                                <small class="text-muted">{{ number_format((float) $row[$key], 1, ',', ' ') }} %</small>
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">{{ __('Aucun chantier.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection

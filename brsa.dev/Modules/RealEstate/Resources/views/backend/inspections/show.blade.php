@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-clipboard-check"></i> {{ $inspection->typeLabel() }} · {{ $inspection->inspection_date?->format('d/m/Y') }}</h4>
            <div class="text-muted">
                {{ $inspection->lease?->code }} · {{ $inspection->unit?->property?->name }} · {{ $inspection->unit?->name }}
                · <span class="badge bg-{{ $inspection->statusEnum()->color() }}">{{ $inspection->statusLabel() }}</span>
            </div>
        </div>
        <div class="d-flex gap-2">
            @can('realestate-inspection-manage')
            <a href="{{ route('realestate.inspections.edit', $inspection) }}" class="btn btn-outline-secondary"><i class="ti ti-edit"></i> {{ __('Modifier') }}</a>
            @endcan
            <a href="{{ route('realestate.inspections.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
        </div>
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Informations') }}</strong></div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Bail') }}</span><a href="{{ route('realestate.leases.show', $inspection->lease_id) }}">{{ $inspection->lease?->code }}</a></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Locataire') }}</span><span>{{ $inspection->lease?->tenant?->displayName() ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Inspecteur') }}</span><span>{{ $inspection->inspector?->name ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Retenue sur dépôt') }}</span><span class="fw-semibold">{{ number_format((float) $inspection->deposit_deduction_amount, 0, ',', ' ') }} FCFA</span></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Relevés de compteurs') }}</strong></div>
                <div class="card-body small">
                    @forelse(($inspection->meter_readings ?? []) as $meter => $value)
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ ucfirst($meter) }}</span><span class="fw-semibold">{{ $value }}</span></div>
                    @empty
                        <div class="text-muted">{{ __('Aucun relevé.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header"><strong>{{ __('Constats') }}</strong></div>
                <div class="card-body" style="white-space: pre-line">
                    {{ $inspection->condition_notes['general'] ?? __('Aucun constat saisi.') }}
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

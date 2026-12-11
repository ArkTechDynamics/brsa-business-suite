@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-file-certificate"></i> {{ $mandate->code }}</h4>
            <div class="text-muted">
                {{ $mandate->typeLabel() }} · {{ $mandate->owner?->displayName() }}
                · <span class="badge bg-{{ $mandate->statusEnum()->color() }}">{{ $mandate->statusLabel() }}</span>
            </div>
        </div>
        <div class="d-flex gap-2">
            @can('realestate-mandate-manage')
            @if($mandate->status === 'draft')
            <form action="{{ route('realestate.mandates.activate', $mandate) }}" method="POST">
                @csrf
                <button class="btn btn-success"><i class="ti ti-check"></i> {{ __('Activer') }}</button>
            </form>
            @endif
            @if(in_array($mandate->status, ['active', 'expired'], true))
            <form action="{{ route('realestate.mandates.terminate', $mandate) }}" method="POST" onsubmit="return confirm('{{ __('Résilier ce mandat ?') }}')">
                @csrf
                <button class="btn btn-outline-danger"><i class="ti ti-x"></i> {{ __('Résilier') }}</button>
            </form>
            @endif
            <a href="{{ route('realestate.mandates.edit', $mandate) }}" class="btn btn-outline-secondary"><i class="ti ti-edit"></i> {{ __('Modifier') }}</a>
            @endcan
            <a href="{{ route('realestate.mandates.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
        </div>
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Conditions du mandat') }}</strong></div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Propriétaire') }}</span><span class="fw-semibold">{{ $mandate->owner?->displayName() ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Bien') }}</span><span>{{ $mandate->property?->name ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Lot') }}</span><span>{{ $mandate->unit?->name ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Exclusif') }}</span><span>{{ $mandate->is_exclusive ? __('Oui') : __('Non') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Honoraires') }}</span><span>{{ $mandate->commissionLabel() }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Début') }}</span><span>{{ $mandate->start_date?->format('d/m/Y') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Fin') }}</span><span>{{ $mandate->end_date?->format('d/m/Y') ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Signature') }}</span><span>{{ $mandate->signed_at?->format('d/m/Y') ?: '—' }}</span></div>
                    @if($mandate->notes)
                    <hr>
                    <div class="text-muted">{{ __('Notes') }}</div>
                    <div>{{ $mandate->notes }}</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Baux rattachés') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>{{ __('Bail') }}</th><th>{{ __('Locataire') }}</th><th>{{ __('Période') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                        <tbody>
                        @forelse($mandate->leases as $lease)
                            <tr>
                                <td><a href="{{ route('realestate.leases.show', $lease) }}">{{ $lease->code }}</a></td>
                                <td>{{ $lease->tenant?->displayName() ?: '—' }}</td>
                                <td>{{ $lease->start_date?->format('d/m/Y') }} → {{ $lease->end_date?->format('d/m/Y') }}</td>
                                <td><span class="badge bg-{{ $lease->statusEnum()->color() }}">{{ $lease->statusLabel() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center">{{ __('Aucun bail.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header"><strong>{{ __('Commissions générées') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>{{ __('Source') }}</th><th class="text-end">{{ __('Base') }}</th><th class="text-end">{{ __('Taux') }}</th><th class="text-end">{{ __('Montant HT') }}</th><th class="text-end">{{ __('TVA') }}</th><th class="text-end">{{ __('Total') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                        <tbody>
                        @forelse($mandate->commissions as $commission)
                            <tr>
                                <td>{{ $commission->sourceLabel() }} #{{ $commission->source_id }}</td>
                                <td class="text-end">{{ number_format((float) $commission->base_amount, 0, ',', ' ') }}</td>
                                <td class="text-end">{{ $commission->rate !== null ? rtrim(rtrim(number_format((float) $commission->rate * 100, 2, ',', ' '), '0'), ',') . ' %' : '—' }}</td>
                                <td class="text-end">{{ number_format((float) $commission->amount, 0, ',', ' ') }}</td>
                                <td class="text-end">{{ number_format((float) $commission->tax_amount, 0, ',', ' ') }}</td>
                                <td class="text-end">{{ number_format((float) $commission->total_amount, 0, ',', ' ') }}</td>
                                <td><span class="badge bg-{{ $commission->statusEnum()->color() }}">{{ $commission->statusLabel() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted text-center">{{ __('Aucune commission.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

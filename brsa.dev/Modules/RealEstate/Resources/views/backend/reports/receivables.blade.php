@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0"><i class="ti ti-alert-circle"></i> {{ __('Créances locatives') }}</h4>
            <small class="text-muted">{{ __('Balance âgée des factures de loyer non soldées') }}</small>
        </div>
        <a href="{{ route('realestate.reports.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    <div class="row g-3 mb-3">
        @foreach([
            'current' => __('Non échu'),
            '1_30' => __('1 à 30 jours'),
            '31_60' => __('31 à 60 jours'),
            '61_90' => __('61 à 90 jours'),
            'over_90' => __('Plus de 90 jours'),
        ] as $key => $label)
        <div class="col-md-4 col-xl">
            <div class="card"><div class="card-body">
                <div class="text-muted small">{{ $label }}</div>
                <div class="h6 mb-0 {{ $key === 'over_90' && $aging[$key] > 0 ? 'text-danger' : '' }}">{{ number_format($aging[$key], 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <strong>{{ __('Factures non soldées') }}</strong>
            <span class="fw-semibold">{{ __('Total') }} : {{ number_format($totalReceivable, 0, ',', ' ') }} FCFA</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Facture') }}</th>
                            <th>{{ __('Bail / lot') }}</th>
                            <th>{{ __('Locataire') }}</th>
                            <th>{{ __('Échéance') }}</th>
                            <th class="text-end">{{ __('Total') }}</th>
                            <th class="text-end">{{ __('Payé') }}</th>
                            <th class="text-end">{{ __('Solde') }}</th>
                            <th class="text-end">{{ __('Retard') }}</th>
                            <th>{{ __('Statut') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($invoices as $invoice)
                        <tr class="{{ $invoice->isLate() ? 'table-danger' : '' }}">
                            <td><a href="{{ route('realestate.rents.show', $invoice) }}">{{ $invoice->code }}</a></td>
                            <td>{{ $invoice->lease?->code }}<div class="text-muted small">{{ $invoice->lease?->unit?->property?->name }} · {{ $invoice->lease?->unit?->name }}</div></td>
                            <td>{{ $invoice->lease?->tenant?->displayName() ?: '—' }}</td>
                            <td>{{ $invoice->due_date?->format('d/m/Y') }}</td>
                            <td class="text-end">{{ number_format((float) $invoice->total_amount, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format((float) $invoice->paid_amount, 0, ',', ' ') }}</td>
                            <td class="text-end fw-semibold">{{ number_format($invoice->balance(), 0, ',', ' ') }}</td>
                            <td class="text-end">{{ $invoice->isLate() ? $invoice->daysLate() . ' ' . __('j.') : '—' }}</td>
                            <td><span class="badge bg-{{ $invoice->statusEnum()->color() }}">{{ $invoice->statusLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-muted text-center">{{ __('Aucune créance locative.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            {{ $invoices->links() }}
        </div>
    </div>
</section>
@endsection

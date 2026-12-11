@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    @include('portal::portal.partials.nav')
    @include('portal::portal.partials.flash')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-0"><i class="ti ti-file-invoice"></i> {{ __('Mes factures et paiements') }}</h4>
            <small class="text-muted">{{ __('Consultez vos factures, vos règlements et réglez en ligne') }}</small>
        </div>
        <a href="{{ route('portal.payments.index') }}" class="btn btn-info btn-sm">
            <i class="ti ti-credit-card"></i> {{ __('Payer un solde') }}
        </a>
    </div>

    <div class="row">
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small text-uppercase">{{ __('Total facturé') }}</div>
                <div class="h4 mt-2 mb-0">@include('portal::portal.partials.money', ['amount' => $summary['invoiced']])</div>
            </div></div>
        </div>
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small text-uppercase">{{ __('Total payé') }}</div>
                <div class="h4 mt-2 mb-0">@include('portal::portal.partials.money', ['amount' => $summary['paid']])</div>
            </div></div>
        </div>
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small text-uppercase">{{ __('Solde dû') }}</div>
                <div class="h4 mt-2 mb-0">@include('portal::portal.partials.money', ['amount' => $summary['payable']])</div>
            </div></div>
        </div>
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small text-uppercase">{{ __('Acompte / dépôt') }}</div>
                <div class="h4 mt-2 mb-0">@include('portal::portal.partials.money', ['amount' => $summary['deposit']])</div>
            </div></div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0"><i class="ti ti-receipt"></i> {{ __('Factures') }}</h5></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Référence') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Échéance') }}</th>
                            <th class="text-right">{{ __('Total') }}</th>
                            <th class="text-right">{{ __('Payé') }}</th>
                            <th class="text-right">{{ __('Reste dû') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Paiement') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sales as $sale)
                            @php
                                $due = max(0, (float) $sale->grand_total - (float) ($sale->paid_amount ?? 0));
                                $paymentBadge = \Modules\Portal\Support\PortalLabels::salePayment($sale->payment_status);
                                $saleBadge = \Modules\Portal\Support\PortalLabels::sale($sale->sale_status);
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $sale->reference_no }}</div>
                                    <div class="small text-muted">{{ $saleBadge['label'] }}</div>
                                </td>
                                <td>{{ $sale->created_at?->format('d/m/Y') ?: '—' }}</td>
                                <td>{{ $sale->due_date ? \Illuminate\Support\Carbon::parse($sale->due_date)->format('d/m/Y') : '—' }}</td>
                                <td class="text-right">@include('portal::portal.partials.money', ['amount' => $sale->grand_total])</td>
                                <td class="text-right">@include('portal::portal.partials.money', ['amount' => $sale->paid_amount])</td>
                                <td class="text-right fw-semibold">@include('portal::portal.partials.money', ['amount' => $due])</td>
                                <td><span class="badge badge-{{ $paymentBadge['color'] }}">{{ $paymentBadge['label'] }}</span></td>
                                <td style="min-width: 220px">
                                    @include('portal::portal.partials.payment-actions', [
                                        'saleId' => $sale->id,
                                        'amount' => $due,
                                        'waveConfigured' => $waveConfigured,
                                        'orangeConfigured' => $orangeConfigured,
                                    ])
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucune facture pour le moment.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($sales->hasPages())
            <div class="card-footer">{{ $sales->links() }}</div>
        @endif
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0"><i class="ti ti-cash"></i> {{ __('Derniers règlements enregistrés') }}</h5></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Facture') }}</th><th>{{ __('Moyen') }}</th><th class="text-right">{{ __('Montant') }}</th></tr></thead>
                    <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td>{{ $payment->created_at?->format('d/m/Y H:i') ?: '—' }}</td>
                                <td>{{ $payment->sale?->reference_no ?: '—' }}</td>
                                <td>{{ $payment->paying_method ?: '—' }}</td>
                                <td class="text-right">@include('portal::portal.partials.money', ['amount' => $payment->amount])</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">{{ __('Aucun règlement enregistré.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($payments->hasPages())
            <div class="card-footer">{{ $payments->links() }}</div>
        @endif
    </div>
</section>
@endsection

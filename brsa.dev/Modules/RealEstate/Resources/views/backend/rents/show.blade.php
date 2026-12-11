@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-receipt"></i> {{ $invoice->code }}</h4>
            <div class="text-muted">
                {{ $invoice->lease?->unit?->property?->name }} · {{ $invoice->lease?->unit?->name }}
                · {{ $invoice->lease?->tenant?->displayName() }}
                · <span class="badge bg-{{ $invoice->statusEnum()->color() }}">{{ $invoice->statusLabel() }}</span>
                @if($invoice->isLate())<span class="badge bg-danger">{{ $invoice->daysLate() }} {{ __('j. de retard') }}</span>@endif
            </div>
        </div>
        <div class="d-flex gap-2">
            @can('realestate-rent-generate')
            @if($invoice->status === 'draft')
            <form action="{{ route('realestate.rents.post', $invoice) }}" method="POST">
                @csrf
                <button class="btn btn-info"><i class="ti ti-send"></i> {{ __('Émettre la facture') }}</button>
            </form>
            @endif
            @endcan
            <a href="{{ route('realestate.rents.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
        </div>
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Facture de loyer') }}</strong></div>
                <div class="card-body row g-2 small">
                    <div class="col-md-4"><span class="text-muted">{{ __('Bail') }}</span><div class="fw-semibold"><a href="{{ route('realestate.leases.show', $invoice->lease_id) }}">{{ $invoice->lease?->code }}</a></div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Propriétaire') }}</span><div class="fw-semibold">{{ $invoice->lease?->owner?->displayName() ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Compte client') }}</span><div class="fw-semibold">{{ $invoice->customer?->name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Période') }}</span><div class="fw-semibold">{{ $invoice->period_start?->format('d/m/Y') }} → {{ $invoice->period_end?->format('d/m/Y') }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Date facture') }}</span><div class="fw-semibold">{{ $invoice->invoice_date?->format('d/m/Y') }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Échéance') }}</span><div class="fw-semibold">{{ $invoice->due_date?->format('d/m/Y') }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Quittance') }}</span><div class="fw-semibold">{{ $invoice->quittance_no ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Vente liée') }}</span><div class="fw-semibold">{{ $invoice->sale?->reference_no ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Émise le') }}</span><div class="fw-semibold">{{ $invoice->posted_at?->format('d/m/Y H:i') ?: '—' }}</div></div>
                    @if($invoice->notes)
                    <div class="col-12"><span class="text-muted">{{ __('Notes') }}</span><div style="white-space: pre-line">{{ $invoice->notes }}</div></div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Montants') }}</strong></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Loyer') }}</span><span>{{ number_format((float) $invoice->rent_amount, 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Charges') }}</span><span>{{ number_format((float) $invoice->charges_amount, 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Taxe') }}</span><span>{{ number_format((float) $invoice->tax_amount, 0, ',', ' ') }} FCFA</span></div>
                    <hr>
                    <div class="d-flex justify-content-between"><span class="fw-semibold">{{ __('Total') }}</span><span class="fw-bold">{{ number_format((float) $invoice->total_amount, 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1 text-success"><span>{{ __('Payé') }}</span><span>{{ number_format((float) $invoice->paid_amount, 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1 text-danger"><span>{{ __('Solde') }}</span><span>{{ number_format($invoice->balance(), 0, ',', ' ') }} FCFA</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Encaissements') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Référence') }}</th><th class="text-end">{{ __('Montant') }}</th></tr></thead>
                        <tbody>
                        @forelse($invoice->payments as $payment)
                            <tr>
                                <td>{{ $payment->payment_date?->format('d/m/Y') }}</td>
                                <td>{{ $payment->methodLabel() }}</td>
                                <td>{{ $payment->reference_no ?: '—' }}</td>
                                <td class="text-end fw-semibold">{{ number_format((float) $payment->amount, 0, ',', ' ') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center">{{ __('Aucun encaissement.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>

                    @can('realestate-payment-record')
                    @if(!in_array($invoice->status, ['paid', 'cancelled', 'draft'], true))
                    <form action="{{ route('realestate.rents.payments.store', $invoice) }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-3">
                            <input type="number" step="0.01" min="0.01" max="{{ $invoice->balance() }}" name="amount" class="form-control form-control-sm" placeholder="{{ __('Montant') }}" required>
                        </div>
                        <div class="col-md-3"><input type="date" name="payment_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required></div>
                        <div class="col-md-3">
                            <select name="payment_method" class="form-control form-control-sm">
                                @foreach($paymentMethods as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-3"><button class="btn btn-sm btn-info w-100"><i class="ti ti-cash"></i> {{ __('Encaisser') }}</button></div>
                        <div class="col-md-6"><input type="text" name="reference_no" class="form-control form-control-sm" placeholder="{{ __('Référence (chèque, virement…)') }}"></div>
                        <div class="col-md-6"><input type="text" name="notes" class="form-control form-control-sm" placeholder="{{ __('Notes') }}"></div>
                    </form>
                    @endif
                    @endcan
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Relances et recouvrement') }}</strong>
                    @can('realestate-payment-record')
                    @if($invoice->isPaid() && !$invoice->quittance_no)
                    <form action="{{ route('realestate.rents.quittance', $invoice) }}" method="POST">
                        @csrf
                        <button class="btn btn-sm btn-success"><i class="ti ti-receipt"></i> {{ __('Émettre la quittance') }}</button>
                    </form>
                    @endif
                    @endcan
                </div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>{{ __('Niveau') }}</th><th>{{ __('Canal') }}</th><th>{{ __('Statut') }}</th><th>{{ __('Envoyée le') }}</th></tr></thead>
                        <tbody>
                        @forelse($invoice->reminders as $reminder)
                            <tr>
                                <td>{{ $reminder->levelLabel() }}</td>
                                <td>{{ $reminder->channelLabel() }}</td>
                                <td><span class="badge bg-secondary">{{ $reminder->statusLabel() }}</span></td>
                                <td>{{ $reminder->sent_at?->format('d/m/Y H:i') ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center">{{ __('Aucune relance.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>

                    @can('realestate-collection-manage')
                    @if(!$invoice->isPaid())
                    <form action="{{ route('realestate.rents.remind', $invoice) }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-4">
                            <select name="level" class="form-control form-control-sm">
                                @foreach($reminderLevels as $level => $label)<option value="{{ $level }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="channel" class="form-control form-control-sm">
                                @foreach($reminderChannels as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-4"><button class="btn btn-sm btn-warning w-100">{{ __('Enregistrer la relance') }}</button></div>
                        <div class="col-md-6"><input type="text" name="notes" class="form-control form-control-sm" placeholder="{{ __('Notes') }}"></div>
                        <div class="col-md-6 d-flex align-items-center">
                            <div class="form-check">
                                <input type="checkbox" name="mark_sent" value="1" class="form-check-input" id="mark_sent">
                                <label class="form-check-label small" for="mark_sent">{{ __('Marquer comme envoyée') }}</label>
                            </div>
                        </div>
                    </form>
                    @endif
                    @endcan
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

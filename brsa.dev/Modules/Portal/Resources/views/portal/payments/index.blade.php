@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    @include('portal::portal.partials.nav')
    @include('portal::portal.partials.flash')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-0"><i class="ti ti-credit-card"></i> {{ __('Paiements en ligne') }}</h4>
            <small class="text-muted">{{ __('Réglez votre solde par Wave ou Orange Money') }}</small>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-4 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase">{{ __('Solde à régler') }}</div>
                    <div class="h3 mt-2 mb-1">@include('portal::portal.partials.money', ['amount' => $summary['payable']])</div>
                    <div class="small text-muted">{{ __('Facturé :') }} @include('portal::portal.partials.money', ['amount' => $summary['invoiced']])</div>
                    <div class="small text-muted">{{ __('Payé :') }} @include('portal::portal.partials.money', ['amount' => $summary['paid']])</div>
                    <div class="small text-muted">{{ __('Acompte :') }} @include('portal::portal.partials.money', ['amount' => $summary['deposit']])</div>
                </div>
            </div>
        </div>

        <div class="col-lg-8 mb-3">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-device-mobile"></i> {{ __('Payer mon solde') }}</h5></div>
                <div class="card-body">
                    @if ($summary['payable'] <= 0)
                        <p class="text-muted mb-0">{{ __('Aucun solde à régler. Merci !') }}</p>
                    @else
                        <div class="row">
                            @if ($waveConfigured)
                                <div class="col-md-6 mb-3">
                                    <form method="POST" action="{{ route('portal.pay.wave') }}">
                                        @csrf
                                        <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                        <label class="small text-muted">{{ __('Montant à payer (Wave)') }}</label>
                                        <input class="form-control mb-2" type="number" name="amount" min="1" step="1"
                                               max="{{ (int) $summary['payable'] }}" value="{{ (int) $summary['payable'] }}" required>
                                        <button class="btn btn-outline-primary btn-block"><i class="ti ti-device-mobile"></i> {{ __('Payer avec Wave') }}</button>
                                    </form>
                                </div>
                            @endif

                            @if ($orangeConfigured)
                                <div class="col-md-6 mb-3">
                                    <form method="POST" action="{{ route('portal.pay.orange') }}">
                                        @csrf
                                        <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                        <label class="small text-muted">{{ __('Montant à payer (Orange Money)') }}</label>
                                        <input class="form-control mb-2" type="number" name="amount" min="1" step="1"
                                               max="{{ (int) $summary['payable'] }}" value="{{ (int) $summary['payable'] }}" required>
                                        <button class="btn btn-outline-warning btn-block"><i class="ti ti-device-mobile"></i> {{ __('Payer avec Orange Money') }}</button>
                                    </form>
                                </div>
                            @endif

                            @if (! $waveConfigured && ! $orangeConfigured)
                                <div class="col-12">
                                    <p class="text-muted mb-0"><i class="ti ti-lock"></i> {{ __('Le paiement en ligne n’est pas encore configuré. Contactez BRSA pour régler votre solde.') }}</p>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0"><i class="ti ti-history"></i> {{ __('Historique des paiements en ligne') }}</h5></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Référence') }}</th>
                            <th>{{ __('Opérateur') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th class="text-right">{{ __('Montant') }}</th>
                            <th>{{ __('Statut') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $transaction)
                            @php($status = $transaction->statusEnum())
                            <tr>
                                <td class="fw-semibold">{{ $transaction->reference }}</td>
                                <td>{{ $transaction->providerLabel() }}</td>
                                <td>{{ $transaction->created_at?->format('d/m/Y H:i') ?: '—' }}</td>
                                <td class="text-right">@include('portal::portal.partials.money', ['amount' => $transaction->amount])</td>
                                <td>
                                    <span class="badge badge-{{ $status->color() }}">{{ $status->label() }}</span>
                                    @if ($transaction->failure_reason)
                                        <div class="small text-muted">{{ $transaction->failure_reason }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">{{ __('Aucun paiement en ligne pour le moment.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($transactions->hasPages())
            <div class="card-footer">{{ $transactions->links() }}</div>
        @endif
    </div>
</section>
@endsection

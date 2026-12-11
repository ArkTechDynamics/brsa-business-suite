@extends('backend.layout.main')

@section('content')
@php($status = $transaction->statusEnum())
<section class="container-fluid">
    @include('portal::portal.partials.nav')

    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="ti {{ $status->isSuccessful() ? 'ti-circle-check text-success' : ($status->isFinal() ? 'ti-circle-x text-danger' : 'ti-clock text-warning') }}" style="font-size: 48px"></i>
                    </div>

                    <h4 class="mb-1">
                        @if ($status->isSuccessful())
                            {{ __('Paiement confirmé') }}
                        @elseif ($cancelled)
                            {{ __('Paiement annulé') }}
                        @elseif ($status->isFinal())
                            {{ __('Paiement non abouti') }}
                        @else
                            {{ __('Paiement en cours de vérification') }}
                        @endif
                    </h4>
                    <p class="text-muted">{{ __('Référence : :ref', ['ref' => $transaction->reference]) }}</p>

                    <div class="table-responsive text-left">
                        <table class="table">
                            <tbody>
                                <tr><th>{{ __('Opérateur') }}</th><td>{{ $transaction->providerLabel() }}</td></tr>
                                <tr><th>{{ __('Montant') }}</th><td>@include('portal::portal.partials.money', ['amount' => $transaction->amount])</td></tr>
                                <tr><th>{{ __('Statut') }}</th><td><span class="badge badge-{{ $status->color() }}">{{ $status->label() }}</span></td></tr>
                                <tr><th>{{ __('Date') }}</th><td>{{ $transaction->created_at?->format('d/m/Y H:i') ?: '—' }}</td></tr>
                                @if ($transaction->paid_at)
                                    <tr><th>{{ __('Payé le') }}</th><td>{{ $transaction->paid_at->format('d/m/Y H:i') }}</td></tr>
                                @endif
                                @if ($transaction->sale)
                                    <tr><th>{{ __('Facture') }}</th><td>{{ $transaction->sale->reference_no }}</td></tr>
                                @endif
                                @if ($transaction->failure_reason)
                                    <tr><th>{{ __('Motif') }}</th><td class="text-danger">{{ $transaction->failure_reason }}</td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                    <p class="small text-muted">
                        {{ __('La confirmation peut prendre quelques minutes. Vous pouvez revenir plus tard : le statut est mis à jour automatiquement.') }}
                    </p>

                    <div class="d-flex justify-content-center flex-wrap gap-2">
                        <a class="btn btn-outline-secondary" href="{{ route('portal.payments.index') }}">{{ __('Mes paiements') }}</a>
                        <a class="btn btn-outline-secondary" href="{{ route('portal.invoices.index') }}">{{ __('Mes factures') }}</a>
                        @if ($status->isSuccessful())
                            <button type="button" class="btn btn-info" onclick="window.print()">
                                <i class="ti ti-printer"></i> {{ __('Imprimer le reçu') }}
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

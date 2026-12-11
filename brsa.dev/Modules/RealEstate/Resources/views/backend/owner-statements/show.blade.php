@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-report-money"></i> {{ $statement->code }}</h4>
            <div class="text-muted">
                {{ $statement->owner?->displayName() }}
                · {{ $statement->period_start?->format('d/m/Y') }} → {{ $statement->period_end?->format('d/m/Y') }}
                · <span class="badge bg-{{ $statement->statusEnum()->color() }}">{{ $statement->statusLabel() }}</span>
            </div>
        </div>
        <a href="{{ route('realestate.owner-statements.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Synthèse du relevé') }}</strong></div>
                <div class="card-body row g-2 small">
                    <div class="col-md-3"><span class="text-muted">{{ __('Loyers encaissés') }}</span><div class="fw-semibold">{{ number_format((float) $statement->gross_rent, 0, ',', ' ') }} FCFA</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Honoraires de gérance') }}</span><div class="fw-semibold">- {{ number_format((float) $statement->management_fees, 0, ',', ' ') }} FCFA</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Travaux / charges') }}</span><div class="fw-semibold">- {{ number_format((float) $statement->other_charges, 0, ',', ' ') }} FCFA</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Retenue fiscale') }}</span><div class="fw-semibold">- {{ number_format((float) $statement->tax_withheld, 0, ',', ' ') }} FCFA</div></div>
                    <div class="col-12"><hr class="my-1"></div>
                    <div class="col-md-6"><span class="text-muted">{{ __('Net à reverser au propriétaire') }}</span><div class="h4 mb-0 text-success">{{ number_format((float) $statement->net_payable, 0, ',', ' ') }} FCFA</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Approuvé le') }}</span><div class="fw-semibold">{{ $statement->approved_at?->format('d/m/Y H:i') ?: '—' }}</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Reversé le') }}</span><div class="fw-semibold">{{ $statement->paid_at?->format('d/m/Y H:i') ?: '—' }}</div></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Actions') }}</strong></div>
                <div class="card-body">
                    @can('realestate-owner-statement-manage')
                    @if($statement->status === 'draft')
                        <form action="{{ route('realestate.owner-statements.approve', $statement) }}" method="POST" class="mb-3">
                            @csrf
                            <button class="btn btn-success w-100"><i class="ti ti-check"></i> {{ __('Approuver le relevé') }}</button>
                        </form>
                    @endif
                    @if($statement->status === 'approved')
                        <form action="{{ route('realestate.owner-statements.payout', $statement) }}" method="POST" class="row g-2">
                            @csrf
                            <div class="col-12">
                                <label class="form-label">{{ __('Date de reversement') }}</label>
                                <input type="date" name="payout_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('Mode de paiement') }}</label>
                                <select name="payment_method" class="form-control form-control-sm">
                                    @foreach($paymentMethods as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('Référence bancaire') }}</label>
                                <input type="text" name="bank_reference" class="form-control form-control-sm">
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('Statut du reversement') }}</label>
                                <select name="status" class="form-control form-control-sm">
                                    <option value="paid">{{ __('Payé immédiatement') }}</option>
                                    <option value="pending">{{ __('En attente') }}</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-info w-100"><i class="ti ti-send"></i> {{ __('Enregistrer le reversement') }}</button>
                            </div>
                        </form>
                    @endif
                    @if(in_array($statement->status, ['paid', 'cancelled'], true))
                        <div class="text-muted">{{ __('Aucune action disponible pour ce relevé.') }}</div>
                    @endif
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Détail du relevé') }}</strong></div>
        <div class="card-body">
            <table class="table table-sm align-middle">
                <thead><tr><th>{{ __('Type') }}</th><th>{{ __('Libellé') }}</th><th class="text-end">{{ __('Débit') }}</th><th class="text-end">{{ __('Crédit') }}</th><th class="text-end">{{ __('Effet net') }}</th></tr></thead>
                <tbody>
                @forelse($statement->lines as $line)
                    <tr>
                        <td>{{ $line->typeLabel() }}</td>
                        <td>{{ $line->label }}</td>
                        <td class="text-end">{{ (float) $line->debit ? number_format((float) $line->debit, 0, ',', ' ') : '—' }}</td>
                        <td class="text-end">{{ (float) $line->credit ? number_format((float) $line->credit, 0, ',', ' ') : '—' }}</td>
                        <td class="text-end fw-semibold {{ (float) $line->amount < 0 ? 'text-danger' : 'text-success' }}">{{ number_format((float) $line->amount, 0, ',', ' ') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted text-center">{{ __('Aucune ligne.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><strong>{{ __('Reversements liés') }}</strong></div>
        <div class="card-body">
            <table class="table table-sm align-middle">
                <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Date') }}</th><th>{{ __('Mode') }}</th><th class="text-end">{{ __('Montant') }}</th><th>{{ __('Statut') }}</th><th>{{ __('Comptabilité') }}</th></tr></thead>
                <tbody>
                @forelse($statement->payouts as $payout)
                    <tr>
                        <td>{{ $payout->code }}</td>
                        <td>{{ $payout->payout_date?->format('d/m/Y') }}</td>
                        <td>{{ $payout->methodLabel() }}</td>
                        <td class="text-end">{{ number_format((float) $payout->amount, 0, ',', ' ') }}</td>
                        <td><span class="badge bg-{{ $payout->statusEnum()->color() }}">{{ $payout->statusLabel() }}</span></td>
                        <td><span class="badge bg-secondary">{{ $payout->accounting_status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center">{{ __('Aucun reversement.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection

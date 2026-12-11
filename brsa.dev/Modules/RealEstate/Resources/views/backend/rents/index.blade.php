@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-receipt"></i> {{ __('Loyers et quittances') }}</h4>
            <small class="text-muted">{{ __('Échéancier facturé, encaissements et recouvrement') }}</small>
        </div>
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="text-muted small">{{ __('Total facturé') }}</div>
                <div class="h4 mb-0">{{ number_format($totals['issued'], 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="text-muted small">{{ __('Total encaissé') }}</div>
                <div class="h4 mb-0 text-success">{{ number_format($totals['collected'], 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="text-muted small">{{ __('Solde à recouvrer') }}</div>
                <div class="h4 mb-0 text-danger">{{ number_format($totals['receivable'], 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
    </div>

    @can('realestate-rent-generate')
    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Générer les factures de loyer') }}</strong></div>
        <div class="card-body">
            <form action="{{ route('realestate.rents.generate') }}" method="POST" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-3">
                    <label class="form-label">{{ __('Échéances jusqu\'au') }}</label>
                    <input type="date" name="until" class="form-control" value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Bail (optionnel)') }}</label>
                    <select name="lease_id" class="form-control">
                        <option value="">{{ __('Tous les baux actifs') }}</option>
                        @foreach($leases as $lease)
                            <option value="{{ $lease->id }}">{{ $lease->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-info w-100"><i class="ti ti-refresh"></i> {{ __('Générer') }}</button>
                </div>
            </form>
        </div>
    </div>
    @endcan

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Facture, bail, locataire…') }}">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach(['draft' => __('Brouillon'), 'posted' => __('Émise'), 'partially_paid' => __('Partiellement payée'), 'paid' => __('Soldée'), 'cancelled' => __('Annulée')] as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="month" name="period" value="{{ request('period') }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <select name="lease_id" class="form-control">
                        <option value="">{{ __('Tous les baux') }}</option>
                        @foreach($leases as $lease)
                            <option value="{{ $lease->id }}" @selected((int) request('lease_id') === (int) $lease->id)>{{ $lease->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-secondary w-100" type="submit"><i class="ti ti-search"></i> {{ __('Rechercher') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Facture') }}</th>
                            <th>{{ __('Bail / lot') }}</th>
                            <th>{{ __('Locataire') }}</th>
                            <th>{{ __('Période') }}</th>
                            <th>{{ __('Échéance') }}</th>
                            <th class="text-end">{{ __('Total') }}</th>
                            <th class="text-end">{{ __('Payé') }}</th>
                            <th class="text-end">{{ __('Solde') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Quittance') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $invoice)
                        <tr class="{{ $invoice->isLate() ? 'table-danger' : '' }}">
                            <td class="fw-semibold"><a href="{{ route('realestate.rents.show', $invoice) }}">{{ $invoice->code }}</a></td>
                            <td>
                                {{ $invoice->lease?->code }}
                                <div class="text-muted small">{{ $invoice->lease?->unit?->property?->name }} · {{ $invoice->lease?->unit?->name }}</div>
                            </td>
                            <td>{{ $invoice->lease?->tenant?->displayName() ?: '—' }}</td>
                            <td>{{ $invoice->period_start?->format('d/m/Y') }}<div class="text-muted small">→ {{ $invoice->period_end?->format('d/m/Y') }}</div></td>
                            <td>
                                {{ $invoice->due_date?->format('d/m/Y') }}
                                @if($invoice->isLate())<div class="text-danger small">{{ $invoice->daysLate() }} {{ __('j. de retard') }}</div>@endif
                            </td>
                            <td class="text-end">{{ number_format((float) $invoice->total_amount, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format((float) $invoice->paid_amount, 0, ',', ' ') }}</td>
                            <td class="text-end fw-semibold">{{ number_format($invoice->balance(), 0, ',', ' ') }}</td>
                            <td><span class="badge bg-{{ $invoice->statusEnum()->color() }}">{{ $invoice->statusLabel() }}</span></td>
                            <td>{{ $invoice->quittance_no ?: '—' }}</td>
                            <td class="text-end">
                                <a href="{{ route('realestate.rents.show', $invoice) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('realestate-rent-generate')
                                @if($invoice->status === 'draft')
                                <form action="{{ route('realestate.rents.post', $invoice) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-info" title="{{ __('Émettre') }}"><i class="ti ti-send"></i></button>
                                </form>
                                @endif
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="11" class="text-center text-muted py-4">{{ __('Aucune facture de loyer.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $invoices->links() }}
        </div>
    </div>
</section>
@endsection

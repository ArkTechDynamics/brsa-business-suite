@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-percentage"></i> {{ __('Commissions de l\'agence') }}</h4>
            <small class="text-muted">{{ __('Honoraires de location, gérance et vente') }}</small>
        </div>
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card"><div class="card-body">
                <div class="text-muted small">{{ __('Montant HT') }}</div>
                <div class="h5 mb-0">{{ number_format($totals['amount'], 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card"><div class="card-body">
                <div class="text-muted small">{{ __('TVA') }}</div>
                <div class="h5 mb-0">{{ number_format($totals['tax'], 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card"><div class="card-body">
                <div class="text-muted small">{{ __('Total TTC') }}</div>
                <div class="h5 mb-0">{{ number_format($totals['total'], 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card"><div class="card-body">
                <div class="text-muted small">{{ __('En attente de facturation') }}</div>
                <div class="h5 mb-0 text-warning">{{ number_format($totals['pending'], 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-2">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach(['pending' => __('À facturer'), 'invoiced' => __('Facturée'), 'paid' => __('Payée')] as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="source_type" class="form-control">
                        <option value="">{{ __('Toutes sources') }}</option>
                        <option value="lease" @selected(request('source_type') === 'lease')>{{ __('Bail') }}</option>
                        <option value="sale_deal" @selected(request('source_type') === 'sale_deal')>{{ __('Vente') }}</option>
                    </select>
                </div>
                <div class="col-md-3"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
                <div class="col-md-3"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
                <div class="col-md-2"><button class="btn btn-secondary w-100"><i class="ti ti-search"></i> {{ __('Filtrer') }}</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Mandat') }}</th>
                            <th>{{ __('Source') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th class="text-end">{{ __('Base') }}</th>
                            <th class="text-end">{{ __('Taux') }}</th>
                            <th class="text-end">{{ __('HT') }}</th>
                            <th class="text-end">{{ __('TVA') }}</th>
                            <th class="text-end">{{ __('Total') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($commissions as $commission)
                        <tr>
                            <td>{{ $commission->earned_at?->format('d/m/Y') ?: '—' }}</td>
                            <td>{{ $commission->mandate?->code ?: '—' }}<div class="text-muted small">{{ $commission->mandate?->owner?->displayName() }}</div></td>
                            <td>{{ $commission->sourceLabel() }} #{{ $commission->source_id }}</td>
                            <td>{{ $commission->commission_type === 'fixed' ? __('Fixe') : __('Pourcentage') }}</td>
                            <td class="text-end">{{ number_format((float) $commission->base_amount, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ $commission->rate !== null ? rtrim(rtrim(number_format((float) $commission->rate * 100, 2, ',', ' '), '0'), ',') . ' %' : '—' }}</td>
                            <td class="text-end">{{ number_format((float) $commission->amount, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format((float) $commission->tax_amount, 0, ',', ' ') }}</td>
                            <td class="text-end fw-semibold">{{ number_format((float) $commission->total_amount, 0, ',', ' ') }}</td>
                            <td><span class="badge bg-{{ $commission->statusEnum()->color() }}">{{ $commission->statusLabel() }}</span></td>
                            <td class="text-end">
                                @can('realestate-commission-view')
                                <form action="{{ route('realestate.commissions.status', $commission) }}" method="POST" class="d-flex gap-1 justify-content-end">
                                    @csrf
                                    <select name="status" class="form-control form-control-sm" style="width: 120px">
                                        <option value="pending" @selected($commission->status === 'pending')>{{ __('À facturer') }}</option>
                                        <option value="invoiced" @selected($commission->status === 'invoiced')>{{ __('Facturée') }}</option>
                                        <option value="paid" @selected($commission->status === 'paid')>{{ __('Payée') }}</option>
                                    </select>
                                    <button class="btn btn-sm btn-outline-secondary"><i class="ti ti-check"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="11" class="text-center text-muted py-4">{{ __('Aucune commission.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $commissions->links() }}
        </div>
    </div>
</section>
@endsection

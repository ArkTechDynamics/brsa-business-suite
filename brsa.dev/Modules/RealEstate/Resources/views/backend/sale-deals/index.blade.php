@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-home-dollar"></i> {{ __('Ventes de biens') }}</h4>
            <small class="text-muted">{{ __('Prospects, offres, accords et commissions de vente') }}</small>
        </div>
        @can('realestate-property-create')
        <a href="{{ route('realestate.sale-deals.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouvelle transaction') }}</a>
        @endcan
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-6">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Code ou acheteur…') }}">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-secondary w-100"><i class="ti ti-search"></i> {{ __('Rechercher') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Acheteur') }}</th>
                            <th>{{ __('Bien / lot') }}</th>
                            <th>{{ __('Mandat') }}</th>
                            <th class="text-end">{{ __('Prix') }}</th>
                            <th class="text-end">{{ __('Commission') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Réalisée le') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deals as $deal)
                        <tr>
                            <td class="fw-semibold">{{ $deal->code }}</td>
                            <td>{{ $deal->buyer?->company_name ?: $deal->buyer?->name ?: '—' }}</td>
                            <td>
                                {{ $deal->property?->name ?: '—' }}
                                @if($deal->unit)<div class="text-muted small">{{ $deal->unit->name }}</div>@endif
                            </td>
                            <td>{{ $deal->mandate?->code ?: '—' }}</td>
                            <td class="text-end">{{ number_format((float) $deal->deal_price, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format((float) $deal->commission_amount, 0, ',', ' ') }}</td>
                            <td><span class="badge bg-{{ $deal->statusEnum()->color() }}">{{ $deal->statusLabel() }}</span></td>
                            <td>{{ $deal->completed_at?->format('d/m/Y') ?: '—' }}</td>
                            <td class="text-end">
                                @can('realestate-property-edit')
                                <a href="{{ route('realestate.sale-deals.edit', $deal) }}" class="btn btn-sm btn-outline-secondary"><i class="ti ti-edit"></i></a>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">{{ __('Aucune transaction de vente.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $deals->links() }}
        </div>
    </div>
</section>
@endsection

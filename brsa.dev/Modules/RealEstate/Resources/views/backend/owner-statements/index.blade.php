@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-report-money"></i> {{ __('Relevés propriétaires') }}</h4>
            <small class="text-muted">{{ __('Gérance : loyers encaissés, honoraires, travaux et reversements') }}</small>
        </div>
    </div>

    @include('realestate::backend.partials.alerts')

    @can('realestate-owner-statement-manage')
    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Générer un relevé mensuel') }}</strong></div>
        <div class="card-body">
            <form action="{{ route('realestate.owner-statements.generate') }}" method="POST" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-3">
                    <label class="form-label">{{ __('Période') }}</label>
                    <input type="month" name="period" class="form-control" value="{{ date('Y-m') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Propriétaire (optionnel)') }}</label>
                    <select name="owner_id" class="form-control">
                        <option value="">{{ __('Tous les propriétaires concernés') }}</option>
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}">{{ $owner->company_name ?: $owner->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Retenue fiscale') }}</label>
                    <input type="number" step="0.01" min="0" name="tax_withheld" class="form-control" value="0">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-info w-100"><i class="ti ti-refresh"></i> {{ __('Générer') }}</button>
                </div>
            </form>
        </div>
    </div>
    @endcan

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <select name="owner_id" class="form-control">
                        <option value="">{{ __('Tous les propriétaires') }}</option>
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}" @selected((int) request('owner_id') === (int) $owner->id)>{{ $owner->company_name ?: $owner->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach(['draft' => __('Brouillon'), 'approved' => __('Approuvé'), 'paid' => __('Reversé'), 'cancelled' => __('Annulé')] as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="month" name="period" value="{{ request('period') }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-secondary w-100" type="submit"><i class="ti ti-search"></i> {{ __('Filtrer') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Propriétaire') }}</th>
                            <th>{{ __('Période') }}</th>
                            <th class="text-end">{{ __('Loyers') }}</th>
                            <th class="text-end">{{ __('Honoraires') }}</th>
                            <th class="text-end">{{ __('Travaux / taxes') }}</th>
                            <th class="text-end">{{ __('Net à reverser') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($statements as $statement)
                        <tr>
                            <td class="fw-semibold">{{ $statement->code }}</td>
                            <td>{{ $statement->owner?->displayName() ?: '—' }}</td>
                            <td>{{ $statement->period_start?->format('d/m/Y') }} → {{ $statement->period_end?->format('d/m/Y') }}</td>
                            <td class="text-end">{{ number_format((float) $statement->gross_rent, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format((float) $statement->management_fees, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format((float) $statement->other_charges + (float) $statement->tax_withheld, 0, ',', ' ') }}</td>
                            <td class="text-end fw-semibold">{{ number_format((float) $statement->net_payable, 0, ',', ' ') }}</td>
                            <td><span class="badge bg-{{ $statement->statusEnum()->color() }}">{{ $statement->statusLabel() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('realestate.owner-statements.show', $statement) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-eye"></i></a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">{{ __('Aucun relevé propriétaire.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $statements->links() }}
        </div>
    </div>
</section>
@endsection

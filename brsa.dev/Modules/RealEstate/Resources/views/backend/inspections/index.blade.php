@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-clipboard-check"></i> {{ __('États des lieux') }}</h4>
            <small class="text-muted">{{ __('Entrée, sortie et contrôles périodiques') }}</small>
        </div>
        @can('realestate-inspection-manage')
        <a href="{{ route('realestate.inspections.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouvel état des lieux') }}</a>
        @endcan
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <select name="inspection_type" class="form-control">
                        <option value="">{{ __('Tous les types') }}</option>
                        @foreach($inspectionTypes as $key => $label)
                            <option value="{{ $key }}" @selected(request('inspection_type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach(['draft' => __('Brouillon'), 'completed' => __('Réalisé'), 'validated' => __('Validé')] as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <select name="lease_id" class="form-control">
                        <option value="">{{ __('Tous les baux') }}</option>
                        @foreach($leases as $lease)
                            <option value="{{ $lease->id }}" @selected((int) request('lease_id') === (int) $lease->id)>{{ $lease->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-secondary w-100" type="submit"><i class="ti ti-search"></i> {{ __('Filtrer') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Bail') }}</th>
                            <th>{{ __('Lot / bien') }}</th>
                            <th>{{ __('Locataire') }}</th>
                            <th>{{ __('Inspecteur') }}</th>
                            <th class="text-end">{{ __('Retenue dépôt') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($inspections as $inspection)
                        <tr>
                            <td class="fw-semibold">{{ $inspection->inspection_date?->format('d/m/Y') }}</td>
                            <td>{{ $inspection->typeLabel() }}</td>
                            <td><a href="{{ route('realestate.leases.show', $inspection->lease_id) }}">{{ $inspection->lease?->code }}</a></td>
                            <td>{{ $inspection->unit?->name }} <div class="text-muted small">{{ $inspection->unit?->property?->name }}</div></td>
                            <td>{{ $inspection->lease?->tenant?->displayName() ?: '—' }}</td>
                            <td>{{ $inspection->inspector?->name ?: '—' }}</td>
                            <td class="text-end">{{ number_format((float) $inspection->deposit_deduction_amount, 0, ',', ' ') }}</td>
                            <td><span class="badge bg-{{ $inspection->statusEnum()->color() }}">{{ $inspection->statusLabel() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('realestate.inspections.show', $inspection) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('realestate-inspection-manage')
                                <a href="{{ route('realestate.inspections.edit', $inspection) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">{{ __('Aucun état des lieux.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $inspections->links() }}
        </div>
    </div>
</section>
@endsection

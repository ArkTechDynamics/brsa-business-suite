@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-file-text"></i> {{ __('Baux') }}</h4>
            <small class="text-muted">{{ __('Contrats de location, échéanciers et quittances') }}</small>
        </div>
        @can('realestate-lease-create')
        <a href="{{ route('realestate.leases.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouveau bail') }}</a>
        @endcan
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Code, locataire, lot…') }}">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach(['draft' => __('Brouillon'), 'active' => __('En cours'), 'renewal_due' => __('Renouvellement'), 'terminated' => __('Résilié'), 'expired' => __('Échu'), 'cancelled' => __('Annulé')] as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="owner_id" class="form-control">
                        <option value="">{{ __('Tous les propriétaires') }}</option>
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}" @selected((int) request('owner_id') === (int) $owner->id)>{{ $owner->company_name ?: $owner->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="tenant_id" class="form-control">
                        <option value="">{{ __('Tous les locataires') }}</option>
                        @foreach($tenants as $tenant)
                            <option value="{{ $tenant->id }}" @selected((int) request('tenant_id') === (int) $tenant->id)>{{ $tenant->company_name ?: $tenant->name }}</option>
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
                            <th>{{ __('Bail') }}</th>
                            <th>{{ __('Lot / bien') }}</th>
                            <th>{{ __('Locataire') }}</th>
                            <th>{{ __('Propriétaire') }}</th>
                            <th>{{ __('Période') }}</th>
                            <th class="text-end">{{ __('Loyer + charges') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leases as $lease)
                        <tr>
                            <td class="fw-semibold"><a href="{{ route('realestate.leases.show', $lease) }}">{{ $lease->code }}</a></td>
                            <td>
                                {{ $lease->unit?->name ?: '—' }}
                                <div class="text-muted small">{{ $lease->unit?->property?->name }}</div>
                            </td>
                            <td>{{ $lease->tenant?->displayName() ?: '—' }}</td>
                            <td>{{ $lease->owner?->displayName() ?: '—' }}</td>
                            <td>
                                {{ $lease->start_date?->format('d/m/Y') }}
                                <div class="text-muted small">→ {{ $lease->end_date?->format('d/m/Y') }}</div>
                            </td>
                            <td class="text-end">{{ number_format($lease->monthlyTotal(), 0, ',', ' ') }}</td>
                            <td><span class="badge bg-{{ $lease->statusEnum()->color() }}">{{ $lease->statusLabel() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('realestate.leases.show', $lease) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('realestate-lease-edit')
                                <a href="{{ route('realestate.leases.edit', $lease) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucun bail enregistré.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $leases->links() }}
        </div>
    </div>
</section>
@endsection

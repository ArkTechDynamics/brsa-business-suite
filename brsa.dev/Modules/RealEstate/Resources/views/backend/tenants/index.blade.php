@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-user-check"></i> {{ __('Locataires') }}</h4>
            <small class="text-muted">{{ __('Fiches locataires, baux et historique') }}</small>
        </div>
        @can('realestate-tenant-manage')
        <a href="{{ route('realestate.tenants.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouveau locataire') }}</a>
        @endcan
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-6">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Code, nom, téléphone…') }}">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach(['active' => __('Actif'), 'blacklisted' => __('Liste noire'), 'inactive' => __('Inactif')] as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-secondary w-100" type="submit"><i class="ti ti-search"></i> {{ __('Rechercher') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Locataire') }}</th>
                            <th>{{ __('Téléphone') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Baux') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tenants as $tenant)
                        <tr>
                            <td class="fw-semibold">{{ $tenant->code }}</td>
                            <td>
                                <a href="{{ route('realestate.tenants.show', $tenant) }}">{{ $tenant->displayName() }}</a>
                                <div class="text-muted small">{{ $tenant->email ?: '—' }}</div>
                            </td>
                            <td>{{ $tenant->phone }}</td>
                            <td>{{ config('realestate.tenant_types.' . $tenant->tenant_type, $tenant->tenant_type) }}</td>
                            <td>{{ $tenant->leases_count }}</td>
                            <td>
                                <span class="badge bg-{{ $tenant->status === 'active' ? 'success' : ($tenant->status === 'blacklisted' ? 'danger' : 'secondary') }}">
                                    {{ $tenant->statusLabel() }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('realestate.tenants.show', $tenant) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('realestate-tenant-manage')
                                <a href="{{ route('realestate.tenants.edit', $tenant) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                <form action="{{ route('realestate.tenants.destroy', $tenant) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer ce locataire ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Supprimer') }}"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Aucun locataire enregistré.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $tenants->links() }}
        </div>
    </div>
</section>
@endsection

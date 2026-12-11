@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-users"></i> {{ __('Propriétaires') }}</h4>
            <small class="text-muted">{{ __('Patrimoine détenu, mandats et relevés de gérance') }}</small>
        </div>
        @can('realestate-owner-manage')
        <a href="{{ route('realestate.owners.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouveau propriétaire') }}</a>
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
                        <option value="active" @selected(request('status') === 'active')>{{ __('Actif') }}</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactif') }}</option>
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
                            <th>{{ __('Propriétaire') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Ville / téléphone') }}</th>
                            <th>{{ __('Biens') }}</th>
                            <th>{{ __('Mandats') }}</th>
                            <th>{{ __('Baux') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($owners as $owner)
                        <tr>
                            <td class="fw-semibold">{{ $owner->code }}</td>
                            <td>
                                <a href="{{ route('realestate.owners.show', $owner) }}">{{ $owner->displayName() }}</a>
                                @if($owner->company_name && $owner->company_name !== $owner->name)
                                    <div class="text-muted small">{{ $owner->name }}</div>
                                @endif
                            </td>
                            <td>{{ config('realestate.owner_types.' . $owner->owner_type, $owner->owner_type) }}</td>
                            <td>
                                <div>{{ $owner->city ?: '—' }}</div>
                                <div class="text-muted small">{{ $owner->phone }}</div>
                            </td>
                            <td>{{ $owner->properties_count }}</td>
                            <td>{{ $owner->mandates_count }}</td>
                            <td>{{ $owner->leases_count }}</td>
                            <td><span class="badge bg-{{ $owner->status === 'active' ? 'success' : 'secondary' }}">{{ $owner->statusLabel() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('realestate.owners.show', $owner) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('realestate-owner-manage')
                                <a href="{{ route('realestate.owners.edit', $owner) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                <form action="{{ route('realestate.owners.destroy', $owner) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer ce propriétaire ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Supprimer') }}"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">{{ __('Aucun propriétaire enregistré.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $owners->links() }}
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-building"></i> {{ __('Biens immobiliers') }}</h4>
            <small class="text-muted">{{ __('Immeubles, maisons, terrains et lots') }}</small>
        </div>
        @can('realestate-property-create')
        <a href="{{ route('realestate.properties.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouveau bien') }}</a>
        @endcan
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Code, nom, adresse…') }}">
                </div>
                <div class="col-md-2">
                    <select name="property_type" class="form-control">
                        <option value="">{{ __('Tous les types') }}</option>
                        @foreach($propertyTypes as $key => $label)
                            <option value="{{ $key }}" @selected(request('property_type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach(['draft' => __('Brouillon'), 'active' => __('Actif'), 'inactive' => __('Inactif'), 'archived' => __('Archivé')] as $key => $label)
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
                    <button class="btn btn-secondary w-100" type="submit"><i class="ti ti-search"></i> {{ __('Rechercher') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Bien') }}</th>
                            <th>{{ __('Propriétaire') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Ville') }}</th>
                            <th>{{ __('Lots') }}</th>
                            <th>{{ __('Publication') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($properties as $property)
                        <tr>
                            <td class="fw-semibold">{{ $property->code }}</td>
                            <td>
                                <a href="{{ route('realestate.properties.show', $property) }}">{{ $property->name }}</a>
                                <div class="text-muted small">{{ $property->district ?: $property->address }}</div>
                            </td>
                            <td>{{ $property->owner?->displayName() ?: '—' }}</td>
                            <td>{{ $property->typeLabel() }}</td>
                            <td>{{ $property->city }}</td>
                            <td>{{ $property->units_count }}</td>
                            <td>
                                @if($property->is_published)
                                    <span class="badge bg-info">{{ __('Publié') }}</span>
                                @else
                                    <span class="badge bg-light text-dark">{{ __('Non publié') }}</span>
                                @endif
                            </td>
                            <td><span class="badge bg-{{ $property->statusEnum()->color() }}">{{ $property->statusLabel() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('realestate.properties.show', $property) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('realestate-property-edit')
                                <a href="{{ route('realestate.properties.edit', $property) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                @endcan
                                @can('realestate-property-delete')
                                <form action="{{ route('realestate.properties.destroy', $property) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer ce bien ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Supprimer') }}"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">{{ __('Aucun bien enregistré.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $properties->links() }}
        </div>
    </div>
</section>
@endsection

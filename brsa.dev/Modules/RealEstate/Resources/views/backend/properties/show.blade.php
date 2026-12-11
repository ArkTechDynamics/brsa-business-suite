@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-building"></i> {{ $property->code }} · {{ $property->name }}</h4>
            <div class="text-muted">
                {{ $property->typeLabel() }} · {{ $property->city }}
                · <span class="badge bg-{{ $property->statusEnum()->color() }}">{{ $property->statusLabel() }}</span>
                @if($property->is_published)<span class="badge bg-info">{{ __('Publié') }}</span>@endif
            </div>
        </div>
        <div class="d-flex gap-2">
            @can('realestate-property-edit')
            <a href="{{ route('realestate.properties.edit', $property) }}" class="btn btn-outline-secondary"><i class="ti ti-edit"></i> {{ __('Modifier') }}</a>
            @endcan
            <a href="{{ route('realestate.properties.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
        </div>
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Fiche du bien') }}</strong></div>
                <div class="card-body row g-2 small">
                    <div class="col-md-4"><span class="text-muted">{{ __('Propriétaire') }}</span><div class="fw-semibold">{{ $property->owner?->displayName() ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Type') }}</span><div class="fw-semibold">{{ $property->typeLabel() }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Pays') }}</span><div class="fw-semibold">{{ $property->country?->name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Ville / quartier') }}</span><div class="fw-semibold">{{ $property->city }} · {{ $property->district ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Année de construction') }}</span><div class="fw-semibold">{{ $property->year_built ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Valeur vénale') }}</span><div class="fw-semibold">{{ $property->sale_price ? number_format((float) $property->sale_price, 0, ',', ' ') . ' FCFA' : '—' }}</div></div>
                    <div class="col-12"><span class="text-muted">{{ __('Adresse') }}</span><div class="fw-semibold">{{ $property->address }}</div></div>
                    @if($property->description)
                    <div class="col-12"><span class="text-muted">{{ __('Description') }}</span><div>{{ $property->description }}</div></div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Occupation') }}</strong></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Lots') }}</span><span class="fw-semibold">{{ $property->units->count() }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Loués') }}</span><span class="fw-semibold">{{ $property->units->where('status', 'rented')->count() }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Disponibles') }}</span><span class="fw-semibold">{{ $property->units->where('status', 'available')->count() }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Mandats') }}</span><span class="fw-semibold">{{ $property->mandates->count() }}</span></div>
                    <hr>
                    <div class="text-muted small">{{ __('Loyer potentiel mensuel des lots disponibles') }}</div>
                    <div class="h5 mb-0">{{ number_format((float) $property->units->where('status', 'available')->sum('rent_amount'), 0, ',', ' ') }} FCFA</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>{{ __('Lots du bien') }}</strong>
            @can('realestate-unit-manage')
            <a href="{{ route('realestate.units.create', $property) }}" class="btn btn-sm btn-info"><i class="ti ti-plus"></i> {{ __('Ajouter un lot') }}</a>
            @endcan
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Lot') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Étage') }}</th>
                            <th class="text-end">{{ __('Loyer') }}</th>
                            <th class="text-end">{{ __('Charges') }}</th>
                            <th class="text-end">{{ __('Dépôt') }}</th>
                            <th>{{ __('Locataire actuel') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($property->units as $unit)
                        <tr>
                            <td class="fw-semibold">{{ $unit->code }}</td>
                            <td>{{ $unit->name }}</td>
                            <td>{{ $unit->typeLabel() }}</td>
                            <td>{{ $unit->floor ?: '—' }}</td>
                            <td class="text-end">{{ number_format((float) $unit->rent_amount, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format((float) $unit->charges_amount, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format((float) $unit->deposit_amount, 0, ',', ' ') }}</td>
                            <td>{{ $unit->activeLease?->tenant?->displayName() ?: '—' }}</td>
                            <td><span class="badge bg-{{ $unit->statusEnum()->color() }}">{{ $unit->statusLabel() }}</span></td>
                            <td class="text-end">
                                @can('realestate-unit-manage')
                                <a href="{{ route('realestate.units.edit', $unit) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                <form action="{{ route('realestate.units.destroy', $unit) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer ce lot ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Supprimer') }}"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                                @can('realestate-lease-create')
                                <a href="{{ route('realestate.leases.create', ['unit_id' => $unit->id]) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Créer un bail') }}"><i class="ti ti-file-plus"></i></a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-3">{{ __('Aucun lot pour ce bien.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-file-certificate"></i> {{ __('Mandats') }}</h4>
            <small class="text-muted">{{ __('Mandats de gestion, location et vente, honoraires de l\'agence') }}</small>
        </div>
        @can('realestate-mandate-manage')
        <a href="{{ route('realestate.mandates.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouveau mandat') }}</a>
        @endcan
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Code ou propriétaire…') }}">
                </div>
                <div class="col-md-2">
                    <select name="mandate_type" class="form-control">
                        <option value="">{{ __('Tous les types') }}</option>
                        @foreach($mandateTypes as $key => $label)
                            <option value="{{ $key }}" @selected(request('mandate_type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach(['draft' => __('Brouillon'), 'active' => __('Actif'), 'expired' => __('Expiré'), 'terminated' => __('Résilié'), 'completed' => __('Réalisé')] as $key => $label)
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
                            <th>{{ __('Propriétaire') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Bien / lot') }}</th>
                            <th>{{ __('Période') }}</th>
                            <th>{{ __('Honoraires') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($mandates as $mandate)
                        <tr>
                            <td class="fw-semibold">{{ $mandate->code }}</td>
                            <td>{{ $mandate->owner?->displayName() ?: '—' }}</td>
                            <td>
                                {{ $mandate->typeLabel() }}
                                @if($mandate->is_exclusive)<span class="badge bg-info">{{ __('Exclusif') }}</span>@endif
                            </td>
                            <td>
                                {{ $mandate->property?->name ?: '—' }}
                                @if($mandate->unit)<div class="text-muted small">{{ $mandate->unit->name }}</div>@endif
                            </td>
                            <td>
                                {{ $mandate->start_date?->format('d/m/Y') }}
                                @if($mandate->end_date)<div class="text-muted small">→ {{ $mandate->end_date->format('d/m/Y') }}</div>@endif
                            </td>
                            <td>{{ $mandate->commissionLabel() }}</td>
                            <td><span class="badge bg-{{ $mandate->statusEnum()->color() }}">{{ $mandate->statusLabel() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('realestate.mandates.show', $mandate) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('realestate-mandate-manage')
                                <a href="{{ route('realestate.mandates.edit', $mandate) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                <form action="{{ route('realestate.mandates.destroy', $mandate) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer ce mandat ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Supprimer') }}"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucun mandat enregistré.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $mandates->links() }}
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-truck"></i> {{ __('Véhicules') }}</h4>
            <small class="text-muted">{{ __('Parc automobile, documents réglementaires et statuts') }}</small>
        </div>
        @can('fleet-vehicle-create')
        <a href="{{ route('fleet.vehicles.create') }}" class="btn btn-info">
            <i class="ti ti-plus"></i> {{ __('Nouveau véhicule') }}
        </a>
        @endcan
    </div>

    @include('fleet::backend.partials.flashes')

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row mb-3">
                <div class="col-md-5 mb-2">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                           placeholder="{{ __('Code, immatriculation, marque, modèle, VIN…') }}">
                </div>
                <div class="col-md-3 mb-2">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <select name="type" class="form-control">
                        <option value="">{{ __('Tous les types') }}</option>
                        @foreach($types as $type)
                            <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <button class="btn btn-secondary btn-block" type="submit"><i class="ti ti-search"></i> {{ __('Rechercher') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Véhicule') }}</th>
                            <th>{{ __('Marque / modèle') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Chauffeur') }}</th>
                            <th>{{ __('Kilométrage') }}</th>
                            <th>{{ __('Documents') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vehicles as $vehicle)
                        <tr>
                            <td>
                                <a href="{{ route('fleet.vehicles.show', $vehicle) }}" class="font-weight-bold">{{ $vehicle->plate_number }}</a>
                                <div class="text-muted small">{{ $vehicle->code }}</div>
                            </td>
                            <td>
                                <div>{{ $vehicle->make }} {{ $vehicle->model }}</div>
                                <div class="text-muted small">{{ $vehicle->year ?: '—' }} @if($vehicle->vin) · {{ $vehicle->vin }} @endif</div>
                            </td>
                            <td>
                                <span class="badge badge-{{ $vehicle->vehicle_type?->color() ?? 'secondary' }}">{{ $vehicle->vehicle_type?->label() ?? '—' }}</span>
                                <div class="text-muted small">{{ $vehicle->ownership_type?->label() }}</div>
                            </td>
                            <td>{{ $vehicle->driver?->name ?: '—' }}</td>
                            <td>
                                {{ number_format((float) $vehicle->odometer, 1, ',', ' ') }} {{ $vehicle->odometer_unit }}
                            </td>
                            <td class="small">
                                <div class="{{ $vehicle->hasValidInsurance() ? 'text-muted' : 'text-danger font-weight-bold' }}">
                                    <i class="ti ti-shield"></i> {{ $vehicle->insurance_expires_at?->format('d/m/Y') ?? '—' }}
                                </div>
                                <div class="{{ $vehicle->hasValidTechnicalVisit() ? 'text-muted' : 'text-danger font-weight-bold' }}">
                                    <i class="ti ti-clipboard-check"></i> {{ $vehicle->technical_visit_expires_at?->format('d/m/Y') ?? '—' }}
                                </div>
                            </td>
                            <td>@include('fleet::backend.partials.status-badge', ['status' => $vehicle->status])</td>
                            <td class="text-right">
                                <a href="{{ route('fleet.vehicles.show', $vehicle) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('fleet-vehicle-edit')
                                <a href="{{ route('fleet.vehicles.edit', $vehicle) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                @endcan
                                @can('fleet-vehicle-delete')
                                <form action="{{ route('fleet.vehicles.destroy', $vehicle) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Archiver ce véhicule ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Archiver') }}"><i class="ti ti-archive"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucun véhicule enregistré.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $vehicles->links() }}
        </div>
    </div>
</section>
@endsection

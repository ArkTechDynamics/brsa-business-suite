@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-alert-triangle"></i> {{ __('Incidents') }}</h4>
            <small class="text-muted">
                {{ __(':open incident(s) ouvert(s) · coût cumulé : :cost FCFA', ['open' => $stats['open'], 'cost' => number_format($stats['cost'], 0, ',', ' ')]) }}
            </small>
        </div>
    </div>

    @include('fleet::backend.partials.flashes')

    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Déclarer un incident') }}</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('fleet.incidents.store') }}" class="row">
                @csrf
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Véhicule') }} *</label>
                    <select name="vehicle_id" class="form-control" required>
                        <option value="">{{ __('— Choisir —') }}</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((int) old('vehicle_id') === (int) $vehicle->id)>{{ $vehicle->plate_number }} · {{ $vehicle->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Chauffeur') }}</label>
                    <select name="driver_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($drivers as $driver)
                            <option value="{{ $driver->id }}" @selected((int) old('driver_id') === (int) $driver->id)>{{ $driver->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Date / heure') }} *</label>
                    <input type="datetime-local" name="incident_at" required class="form-control" value="{{ old('incident_at', now()->format('Y-m-d\TH:i')) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Type') }} *</label>
                    <select name="incident_type" class="form-control" required>
                        @foreach($types as $type)
                            <option value="{{ $type->value }}" @selected(old('incident_type', 'accident') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Gravité') }} *</label>
                    <select name="severity" class="form-control" required>
                        @foreach($severities as $severity)
                            <option value="{{ $severity->value }}" @selected(old('severity', 'minor') === $severity->value)>{{ $severity->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Coût réparation') }}</label>
                    <input type="number" step="0.01" min="0" name="repair_cost" class="form-control" value="{{ old('repair_cost') }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('N° PV police') }}</label>
                    <input type="text" name="police_report_no" class="form-control" value="{{ old('police_report_no') }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('N° sinistre assurance') }}</label>
                    <input type="text" name="insurance_claim_no" class="form-control" value="{{ old('insurance_claim_no') }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Lieu') }}</label>
                    <input type="text" name="location" class="form-control" value="{{ old('location') }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Statut') }}</label>
                    <select name="status" class="form-control">
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', 'open') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 form-group">
                    <label class="form-label">{{ __('Description') }} *</label>
                    <textarea name="description" rows="2" required class="form-control">{{ old('description') }}</textarea>
                </div>
                <div class="col-12">
                    <button class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Enregistrer l\'incident') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row mb-3">
                <div class="col-md-3 mb-2">
                    <select name="vehicle_id" class="form-control">
                        <option value="">{{ __('Tous les véhicules') }}</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((int) request('vehicle_id') === (int) $vehicle->id)>{{ $vehicle->plate_number }} · {{ $vehicle->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <select name="type" class="form-control">
                        <option value="">{{ __('Tous les types') }}</option>
                        @foreach($types as $type)
                            <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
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
                    <button class="btn btn-secondary btn-block" type="submit"><i class="ti ti-search"></i> {{ __('Filtrer') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Véhicule') }}</th>
                            <th>{{ __('Chauffeur') }}</th>
                            <th>{{ __('Type / gravité') }}</th>
                            <th>{{ __('Description') }}</th>
                            <th class="text-right">{{ __('Coût') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($incidents as $incident)
                        <tr>
                            <td>{{ $incident->incident_at?->format('d/m/Y H:i') }}</td>
                            <td>
                                @if($incident->vehicle)
                                <a href="{{ route('fleet.vehicles.show', $incident->vehicle) }}" class="font-weight-bold">{{ $incident->vehicle->plate_number }}</a>
                                @else
                                —
                                @endif
                            </td>
                            <td>{{ $incident->driver?->name ?: '—' }}</td>
                            <td>
                                <span class="badge badge-{{ $incident->incident_type?->color() ?? 'secondary' }}">{{ $incident->typeLabel() }}</span>
                                <div class="small text-muted">{{ $incident->severityLabel() }}</div>
                            </td>
                            <td class="small" style="max-width: 260px;">{{ \Illuminate\Support\Str::limit($incident->description, 120) }}</td>
                            <td class="text-right">{{ $incident->repair_cost !== null ? number_format((float) $incident->repair_cost, 0, ',', ' ') : '—' }}</td>
                            <td>@include('fleet::backend.partials.status-badge', ['status' => $incident->status])</td>
                            <td class="text-right">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="modal" data-target="#edit-incident-{{ $incident->id }}"><i class="ti ti-edit"></i></button>
                                @if($incident->isOpen())
                                <form action="{{ route('fleet.incidents.close', $incident) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Clôturer cet incident ?') }}')">
                                    @csrf
                                    <input type="hidden" name="repair_cost" value="{{ $incident->repair_cost }}">
                                    <button class="btn btn-sm btn-outline-success" title="{{ __('Clôturer') }}"><i class="ti ti-check"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucun incident enregistré.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $incidents->links() }}
        </div>
    </div>
</section>

@foreach($incidents as $incident)
<div class="modal fade" id="edit-incident-{{ $incident->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('fleet.incidents.update', $incident) }}">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Incident') }} · {{ $incident->vehicle?->plate_number }} · {{ $incident->incident_at?->format('d/m/Y') }}</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body row">
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Date / heure') }} *</label>
                        <input type="datetime-local" name="incident_at" required class="form-control" value="{{ $incident->incident_at?->format('Y-m-d\TH:i') }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Chauffeur') }}</label>
                        <select name="driver_id" class="form-control">
                            <option value="">{{ __('— Aucun —') }}</option>
                            @foreach($drivers as $driver)
                                <option value="{{ $driver->id }}" @selected((int) $incident->driver_id === (int) $driver->id)>{{ $driver->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Statut') }}</label>
                        <select name="status" class="form-control">
                            @foreach($statuses as $status)
                                <option value="{{ $status->value }}" @selected($incident->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Type') }} *</label>
                        <select name="incident_type" class="form-control" required>
                            @foreach($types as $type)
                                <option value="{{ $type->value }}" @selected($incident->incident_type === $type)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Gravité') }} *</label>
                        <select name="severity" class="form-control" required>
                            @foreach($severities as $severity)
                                <option value="{{ $severity->value }}" @selected($incident->severity === $severity)>{{ $severity->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Lieu') }}</label>
                        <input type="text" name="location" class="form-control" value="{{ $incident->location }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Coût réparation') }}</label>
                        <input type="number" step="0.01" min="0" name="repair_cost" class="form-control" value="{{ $incident->repair_cost }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('N° PV police') }}</label>
                        <input type="text" name="police_report_no" class="form-control" value="{{ $incident->police_report_no }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('N° sinistre assurance') }}</label>
                        <input type="text" name="insurance_claim_no" class="form-control" value="{{ $incident->insurance_claim_no }}">
                    </div>
                    <div class="col-12 form-group">
                        <label class="form-label">{{ __('Description') }} *</label>
                        <textarea name="description" rows="3" required class="form-control">{{ $incident->description }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('Annuler') }}</button>
                    <button type="submit" class="btn btn-info">{{ __('Enregistrer') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endsection

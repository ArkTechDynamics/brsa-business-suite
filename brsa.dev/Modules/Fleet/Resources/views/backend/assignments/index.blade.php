@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-route"></i> {{ __('Affectations') }}</h4>
            <small class="text-muted">{{ __('Véhicule ↔ chauffeur ↔ projet / chantier · :count affectation(s) active(s)', ['count' => $activeCount]) }}</small>
        </div>
    </div>

    @include('fleet::backend.partials.flashes')

    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Nouvelle affectation') }}</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('fleet.assignments.store') }}" class="row">
                @csrf
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Véhicule') }} *</label>
                    <select name="vehicle_id" class="form-control" required>
                        <option value="">{{ __('— Choisir —') }}</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((int) old('vehicle_id') === (int) $vehicle->id)>
                                {{ $vehicle->plate_number }} · {{ $vehicle->code }} ({{ $vehicle->statusLabel() }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Chauffeur') }}</label>
                    <select name="driver_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($drivers as $driver)
                            <option value="{{ $driver->id }}" @selected((int) old('driver_id') === (int) $driver->id)>
                                {{ $driver->name }} @if($driver->license_expires_at) (permis : {{ $driver->license_expires_at->format('d/m/Y') }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Début') }} *</label>
                    <input type="datetime-local" name="assigned_from" required class="form-control" value="{{ old('assigned_from', now()->format('Y-m-d\TH:i')) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Kilométrage de départ') }}</label>
                    <input type="number" step="0.1" min="0" name="odometer_start" class="form-control" value="{{ old('odometer_start') }}" placeholder="{{ __('Vide = kilométrage actuel') }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Projet') }}</label>
                    <select name="project_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}" @selected((int) old('project_id') === (int) $project->id)>{{ $project->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Chantier (construction_site_id)') }}</label>
                    <input type="number" min="1" name="construction_site_id" class="form-control" value="{{ old('construction_site_id') }}" placeholder="{{ __('Module BTP') }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Service / département') }}</label>
                    <input type="text" name="department" class="form-control" value="{{ old('department') }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Objet de la mission') }}</label>
                    <input type="text" name="purpose" class="form-control" value="{{ old('purpose') }}">
                </div>
                <div class="col-md-6 form-group">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <input type="text" name="notes" class="form-control" value="{{ old('notes') }}">
                </div>
                @can('fleet-settings-manage')
                <div class="col-md-6 form-group">
                    <label class="form-label">{{ __('Dérogation documents (Direction)') }}</label>
                    <div class="custom-control custom-checkbox mb-1">
                        <input type="checkbox" class="custom-control-input" id="override_documents" name="override_documents" value="1" @checked(old('override_documents'))>
                        <label class="custom-control-label" for="override_documents">{{ __('Contourner assurance / visite technique / permis expirés') }}</label>
                    </div>
                    <input type="text" name="override_reason" class="form-control" value="{{ old('override_reason') }}" placeholder="{{ __('Motif obligatoire (tracé dans les notes)') }}">
                </div>
                @endcan
                <div class="col-12">
                    <button class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Créer l\'affectation') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row mb-3">
                <div class="col-md-4 mb-2">
                    <select name="vehicle_id" class="form-control">
                        <option value="">{{ __('Tous les véhicules') }}</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((int) request('vehicle_id') === (int) $vehicle->id)>{{ $vehicle->plate_number }} · {{ $vehicle->code }}</option>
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
                            <th>{{ __('Véhicule') }}</th>
                            <th>{{ __('Chauffeur') }}</th>
                            <th>{{ __('Période') }}</th>
                            <th>{{ __('Projet / chantier') }}</th>
                            <th>{{ __('Kilométrage') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assignments as $assignment)
                        <tr>
                            <td>
                                @if($assignment->vehicle)
                                <a href="{{ route('fleet.vehicles.show', $assignment->vehicle) }}" class="font-weight-bold">{{ $assignment->vehicle->plate_number }}</a>
                                <div class="text-muted small">{{ $assignment->vehicle->code }}</div>
                                @else
                                <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $assignment->driver?->name ?: '—' }}</td>
                            <td class="small">
                                <div>{{ __('Du') }} {{ $assignment->assigned_from?->format('d/m/Y H:i') }}</div>
                                <div class="text-muted">{{ __('au') }} {{ $assignment->assigned_until?->format('d/m/Y H:i') ?? '…' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $assignment->project?->title ?: '—' }}</div>
                                <div class="text-muted">
                                    {{ $assignment->department ?: '' }}
                                    @if($assignment->construction_site_id) · {{ __('Chantier #:id', ['id' => $assignment->construction_site_id]) }} @endif
                                </div>
                            </td>
                            <td class="small">
                                <div>{{ __('Début') }} : {{ number_format((float) $assignment->odometer_start, 0, ',', ' ') }}</div>
                                <div>{{ __('Fin') }} : {{ $assignment->odometer_end !== null ? number_format((float) $assignment->odometer_end, 0, ',', ' ') : '…' }}</div>
                            </td>
                            <td>@include('fleet::backend.partials.status-badge', ['status' => $assignment->status])</td>
                            <td class="text-right">
                                @if($assignment->status === \Modules\Fleet\Enums\AssignmentStatus::Active)
                                    @can('fleet-assignment-manage')
                                    <button type="button" class="btn btn-sm btn-outline-warning" data-toggle="modal" data-target="#close-assignment-{{ $assignment->id }}">
                                        <i class="ti ti-flag"></i> {{ __('Clôturer') }}
                                    </button>
                                    @endcan
                                @else
                                    <span class="text-muted small">{{ $assignment->assigned_until?->format('d/m/Y') }}</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Aucune affectation enregistrée.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $assignments->links() }}
        </div>
    </div>
</section>

@foreach($assignments as $assignment)
    @if($assignment->status === \Modules\Fleet\Enums\AssignmentStatus::Active)
    <div class="modal fade" id="close-assignment-{{ $assignment->id }}" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form method="POST" action="{{ route('fleet.assignments.close', $assignment) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Clôturer l\'affectation') }} · {{ $assignment->vehicle?->plate_number }}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="form-label">{{ __('Kilométrage de fin') }} *</label>
                            <input type="number" step="0.1" min="0" name="odometer_end" required class="form-control" value="{{ $assignment->vehicle?->odometer }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('Date de fin') }}</label>
                            <input type="datetime-local" name="assigned_until" class="form-control" value="{{ now()->format('Y-m-d\TH:i') }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('Notes de clôture') }}</label>
                            <textarea name="notes" rows="2" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('Annuler') }}</button>
                        <button type="submit" class="btn btn-warning">{{ __('Clôturer') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endforeach
@endsection

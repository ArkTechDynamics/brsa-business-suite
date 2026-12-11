@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-id-badge"></i> {{ __('Chauffeurs') }}</h4>
            <small class="text-muted">{{ __('Permis, statuts et affectations des conducteurs') }}</small>
        </div>
    </div>

    @include('fleet::backend.partials.flashes')

    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Nouveau chauffeur') }}</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('fleet.drivers.store') }}" class="row">
                @csrf
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Code') }}</label>
                    <input type="text" name="code" class="form-control" value="{{ old('code') }}" placeholder="{{ __('Auto') }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Nom complet') }} *</label>
                    <input type="text" name="name" required class="form-control" value="{{ old('name') }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Téléphone') }}</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('N° permis') }} *</label>
                    <input type="text" name="license_no" required class="form-control" value="{{ old('license_no') }}">
                </div>
                <div class="col-md-1 form-group">
                    <label class="form-label">{{ __('Catégorie') }}</label>
                    <input type="text" name="license_category" class="form-control" value="{{ old('license_category') }}" placeholder="C">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Expiration permis') }}</label>
                    <input type="date" name="license_expires_at" class="form-control" value="{{ old('license_expires_at') }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Employé lié') }}</label>
                    <select name="employee_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}" @selected((int) old('employee_id') === (int) $employee->id)>{{ $employee->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Utilisateur lié') }}</label>
                    <select name="user_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" @selected((int) old('user_id') === (int) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Statut') }} *</label>
                    <select name="status" class="form-control" required>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', 'active') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <input type="text" name="notes" class="form-control" value="{{ old('notes') }}">
                </div>
                <div class="col-md-2 d-flex align-items-end form-group">
                    <button class="btn btn-info btn-block"><i class="ti ti-plus"></i> {{ __('Ajouter') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row mb-3">
                <div class="col-md-5 mb-2">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Nom, code, permis, téléphone…') }}">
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
                    <button class="btn btn-secondary btn-block" type="submit"><i class="ti ti-search"></i> {{ __('Rechercher') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Chauffeur') }}</th>
                            <th>{{ __('Téléphone') }}</th>
                            <th>{{ __('Permis') }}</th>
                            <th>{{ __('Expiration permis') }}</th>
                            <th>{{ __('Affectations actives') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($drivers as $driver)
                        <tr>
                            <td>
                                <div class="font-weight-bold">{{ $driver->name }}</div>
                                <div class="text-muted small">{{ $driver->code }} @if($driver->employee) · {{ $driver->employee->name }} @endif</div>
                            </td>
                            <td>{{ $driver->phone ?: '—' }}</td>
                            <td>{{ $driver->license_no }} <span class="text-muted small">{{ $driver->license_category ? '(' . $driver->license_category . ')' : '' }}</span></td>
                            <td class="{{ $driver->isLicenseValid() ? '' : 'text-danger font-weight-bold' }}">
                                {{ $driver->license_expires_at?->format('d/m/Y') ?: '—' }}
                            </td>
                            <td><span class="badge badge-info">{{ (int) $driver->active_assignments_count }}</span></td>
                            <td>@include('fleet::backend.partials.status-badge', ['status' => $driver->status])</td>
                            <td class="text-right">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="modal" data-target="#edit-driver-{{ $driver->id }}" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></button>
                                @can('fleet-driver-manage')
                                <form action="{{ route('fleet.drivers.destroy', $driver) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Archiver ce chauffeur ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Archiver') }}"><i class="ti ti-archive"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Aucun chauffeur enregistré.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $drivers->links() }}
        </div>
    </div>
</section>

@foreach($drivers as $driver)
<div class="modal fade" id="edit-driver-{{ $driver->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('fleet.drivers.update', $driver) }}">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Modifier') }} · {{ $driver->name }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body row">
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Code') }}</label>
                        <input type="text" name="code" class="form-control" value="{{ $driver->code }}">
                    </div>
                    <div class="col-md-8 form-group">
                        <label class="form-label">{{ __('Nom complet') }} *</label>
                        <input type="text" name="name" required class="form-control" value="{{ $driver->name }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="form-label">{{ __('Téléphone') }}</label>
                        <input type="text" name="phone" class="form-control" value="{{ $driver->phone }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="form-label">{{ __('N° permis') }} *</label>
                        <input type="text" name="license_no" required class="form-control" value="{{ $driver->license_no }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Catégorie') }}</label>
                        <input type="text" name="license_category" class="form-control" value="{{ $driver->license_category }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Expiration permis') }}</label>
                        <input type="date" name="license_expires_at" class="form-control" value="{{ $driver->license_expires_at?->format('Y-m-d') }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Statut') }} *</label>
                        <select name="status" class="form-control" required>
                            @foreach($statuses as $status)
                                <option value="{{ $status->value }}" @selected($driver->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="form-label">{{ __('Employé lié') }}</label>
                        <select name="employee_id" class="form-control">
                            <option value="">{{ __('— Aucun —') }}</option>
                            @foreach($employees as $employee)
                                <option value="{{ $employee->id }}" @selected((int) $driver->employee_id === (int) $employee->id)>{{ $employee->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="form-label">{{ __('Utilisateur lié') }}</label>
                        <select name="user_id" class="form-control">
                            <option value="">{{ __('— Aucun —') }}</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" @selected((int) $driver->user_id === (int) $user->id)>{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 form-group">
                        <label class="form-label">{{ __('Notes') }}</label>
                        <textarea name="notes" rows="2" class="form-control">{{ $driver->notes }}</textarea>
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

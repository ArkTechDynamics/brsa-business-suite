@extends('backend.layout.main')

@section('content')
@php
    $v = $vehicle ?? null;
@endphp
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <h4 class="mb-0"><i class="ti ti-truck"></i> {{ $v ? __('Modifier le véhicule') : __('Nouveau véhicule') }}</h4>
        <a href="{{ $v ? route('fleet.vehicles.show', $v) : route('fleet.vehicles.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    @include('fleet::backend.partials.flashes')

    <form method="POST" action="{{ $v ? route('fleet.vehicles.update', $v) : route('fleet.vehicles.store') }}">
        @csrf
        @if($v) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Identification') }}</strong></div>
            <div class="card-body row">
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Code véhicule') }}</label>
                    <input type="text" name="code" class="form-control" value="{{ old('code', $v?->code) }}" placeholder="{{ __('Généré automatiquement si vide') }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Immatriculation') }} *</label>
                    <input type="text" name="plate_number" required class="form-control" value="{{ old('plate_number', $v?->plate_number) }}" placeholder="DK-1234-AB">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Actif lié (assets)') }}</label>
                    <select name="asset_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($assets as $asset)
                            <option value="{{ $asset->id }}" @selected((int) old('asset_id', $v?->asset_id) === (int) $asset->id)>
                                {{ $asset->code }} · {{ $asset->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Entrepôt / site') }}</label>
                    <select name="warehouse_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((int) old('warehouse_id', $v?->warehouse_id) === (int) $warehouse->id)>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Marque') }} *</label>
                    <input type="text" name="make" required class="form-control" value="{{ old('make', $v?->make) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Modèle') }} *</label>
                    <input type="text" name="model" required class="form-control" value="{{ old('model', $v?->model) }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Année') }}</label>
                    <input type="number" name="year" min="1950" max="2100" class="form-control" value="{{ old('year', $v?->year) }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('N° châssis (VIN)') }}</label>
                    <input type="text" name="vin" class="form-control" value="{{ old('vin', $v?->vin) }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Type') }} *</label>
                    <select name="vehicle_type" class="form-control" required>
                        @foreach($types as $type)
                            <option value="{{ $type->value }}" @selected(old('vehicle_type', $v?->vehicle_type?->value ?? 'car') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Propriété') }} *</label>
                    <select name="ownership_type" class="form-control" required>
                        @foreach($ownershipTypes as $ownership)
                            <option value="{{ $ownership->value }}" @selected(old('ownership_type', $v?->ownership_type?->value ?? 'owned') === $ownership->value)>{{ $ownership->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Carburant') }} *</label>
                    <select name="fuel_type" class="form-control" required>
                        @foreach($fuelTypes as $fuel)
                            <option value="{{ $fuel->value }}" @selected(old('fuel_type', $v?->fuel_type?->value ?? 'diesel') === $fuel->value)>{{ $fuel->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Capacité réservoir (L)') }}</label>
                    <input type="number" step="0.01" min="0" name="tank_capacity" class="form-control" value="{{ old('tank_capacity', $v?->tank_capacity) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Chauffeur principal') }}</label>
                    <select name="driver_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($drivers as $driver)
                            <option value="{{ $driver->id }}" @selected((int) old('driver_id', $v?->driver_id) === (int) $driver->id)>
                                {{ $driver->name }} ({{ $driver->statusLabel() }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Suivi, kilométrage et documents') }}</strong></div>
            <div class="card-body row">
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Statut') }} *</label>
                    <select name="status" class="form-control" required>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $v?->status?->value ?? 'available') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">
                        {{ __('Kilométrage') }}
                        @if($v) <small class="text-muted">({{ __('actuel') }} : {{ number_format((float) $v->odometer, 1, ',', ' ') }})</small> @endif
                    </label>
                    <input type="number" step="0.1" min="0" name="odometer" class="form-control" value="{{ old('odometer', $v?->odometer ?? 0) }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Unité') }}</label>
                    <select name="odometer_unit" class="form-control">
                        @foreach($odometerUnits as $unit => $unitLabel)
                            <option value="{{ $unit }}" @selected(old('odometer_unit', $v?->odometer_unit ?? 'km') === $unit)>{{ $unitLabel }}</option>
                        @endforeach
                    </select>
                </div>
                @if($v)
                <div class="col-md-4 form-group">
                    <label class="form-label">{{ __('Motif si correction du kilométrage') }}</label>
                    <input type="text" name="odometer_reason" class="form-control" value="{{ old('odometer_reason') }}" placeholder="{{ __('Obligatoire en cas de baisse') }}">
                    <div class="custom-control custom-checkbox mt-1">
                        <input type="checkbox" class="custom-control-input" id="odometer_correction" name="odometer_correction" value="1" @checked(old('odometer_correction'))>
                        <label class="custom-control-label" for="odometer_correction">{{ __('Correction tracée (R-FLT-01)') }}</label>
                    </div>
                </div>
                @endif

                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Assurance expire le') }}</label>
                    <input type="date" name="insurance_expires_at" class="form-control" value="{{ old('insurance_expires_at', $v?->insurance_expires_at?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Visite technique expire le') }}</label>
                    <input type="date" name="technical_visit_expires_at" class="form-control" value="{{ old('technical_visit_expires_at', $v?->technical_visit_expires_at?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Prochain entretien (km)') }}</label>
                    <input type="number" step="0.1" min="0" name="next_maintenance_odometer" class="form-control" value="{{ old('next_maintenance_odometer', $v?->next_maintenance_odometer) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Prochain entretien (date)') }}</label>
                    <input type="date" name="next_maintenance_date" class="form-control" value="{{ old('next_maintenance_date', $v?->next_maintenance_date?->format('Y-m-d')) }}">
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Acquisition et notes') }}</strong></div>
            <div class="card-body row">
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Date d\'acquisition') }}</label>
                    <input type="date" name="acquisition_date" class="form-control" value="{{ old('acquisition_date', $v?->acquisition_date?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Coût d\'acquisition') }}</label>
                    <input type="number" step="0.01" min="0" name="acquisition_cost" class="form-control" value="{{ old('acquisition_cost', $v?->acquisition_cost) }}">
                </div>
                <div class="col-md-6 form-group">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <textarea name="notes" rows="2" class="form-control">{{ old('notes', $v?->notes) }}</textarea>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $v ? __('Mettre à jour') : __('Créer le véhicule') }}</button>
        </div>
    </form>
</section>
@endsection

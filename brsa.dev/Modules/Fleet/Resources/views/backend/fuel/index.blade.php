@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-gas-station"></i> {{ __('Carburant') }}</h4>
            <small class="text-muted">{{ __('Pleins, consommation et coût du carburant') }}</small>
        </div>
    </div>

    @include('fleet::backend.partials.flashes')

    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Saisie rapide d\'un plein') }}</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('fleet.fuel.store') }}" class="row">
                @csrf
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Véhicule') }} *</label>
                    <select name="vehicle_id" class="form-control" required>
                        <option value="">{{ __('— Choisir —') }}</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((int) old('vehicle_id') === (int) $vehicle->id)>
                                {{ $vehicle->plate_number }} · {{ $vehicle->code }} ({{ number_format((float) $vehicle->odometer, 0, ',', ' ') }} {{ $vehicle->odometer_unit }})
                            </option>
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
                    <input type="datetime-local" name="fueled_at" required class="form-control" value="{{ old('fueled_at', now()->format('Y-m-d\TH:i')) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Type de carburant') }} *</label>
                    <select name="fuel_type" class="form-control" required>
                        @foreach($fuelTypes as $fuel)
                            <option value="{{ $fuel->value }}" @selected(old('fuel_type', 'diesel') === $fuel->value)>{{ $fuel->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Litres') }} *</label>
                    <input type="number" step="0.01" min="0.01" name="liters" required class="form-control" value="{{ old('liters') }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Prix / litre') }} *</label>
                    <input type="number" step="0.0001" min="0" name="unit_price" required class="form-control" value="{{ old('unit_price') }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Montant total') }}</label>
                    <input type="number" step="0.01" min="0" name="total_amount" class="form-control" value="{{ old('total_amount') }}" placeholder="{{ __('Auto = litres × prix') }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Kilométrage') }} *</label>
                    <input type="number" step="0.1" min="0" name="odometer" required class="form-control" value="{{ old('odometer') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="form-label">{{ __('Station') }}</label>
                    <input type="text" name="station_name" class="form-control" value="{{ old('station_name') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="form-label">{{ __('Fournisseur') }}</label>
                    <select name="supplier_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((int) old('supplier_id') === (int) $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label class="form-label">{{ __('Mode de paiement') }}</label>
                    <select name="payment_method" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($paymentMethods as $key => $label)
                            <option value="{{ $key }}" @selected(old('payment_method') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8 form-group">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <input type="text" name="notes" class="form-control" value="{{ old('notes') }}">
                </div>
                <div class="col-md-4 form-group d-flex align-items-end">
                    <div>
                        <input type="hidden" name="is_full_tank" value="0">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="is_full_tank" name="is_full_tank" value="1" @checked(old('is_full_tank', true))>
                            <label class="custom-control-label" for="is_full_tank">{{ __('Plein complet (calcul consommation)') }}</label>
                        </div>
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="confirm_capacity_overflow" name="confirm_capacity_overflow" value="1" @checked(old('confirm_capacity_overflow'))>
                            <label class="custom-control-label" for="confirm_capacity_overflow">{{ __('Confirmer dépassement réservoir (> 5 %)') }}</label>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <button class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ __('Enregistrer le plein') }}</button>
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
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control">
                </div>
                <div class="col-md-3 mb-2">
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control">
                </div>
                <div class="col-md-2 mb-2">
                    <button class="btn btn-secondary btn-block" type="submit"><i class="ti ti-search"></i> {{ __('Filtrer') }}</button>
                </div>
            </form>

            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="alert alert-light border mb-0">
                        <strong>{{ __('Total filtré') }}</strong> ·
                        {{ number_format($totals['liters'], 2, ',', ' ') }} L ·
                        <strong>{{ number_format($totals['amount'], 0, ',', ' ') }} FCFA</strong>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Véhicule') }}</th>
                            <th>{{ __('Chauffeur') }}</th>
                            <th>{{ __('Litres') }}</th>
                            <th>{{ __('Prix/L') }}</th>
                            <th>{{ __('Montant') }}</th>
                            <th>{{ __('Kilométrage') }}</th>
                            <th>{{ __('Station') }}</th>
                            <th>{{ __('Plein') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->fueled_at?->format('d/m/Y H:i') }}</td>
                            <td>
                                @if($log->vehicle)
                                <a href="{{ route('fleet.vehicles.show', $log->vehicle) }}" class="font-weight-bold">{{ $log->vehicle->plate_number }}</a>
                                @else
                                —
                                @endif
                            </td>
                            <td>{{ $log->driver?->name ?: '—' }}</td>
                            <td>{{ number_format((float) $log->liters, 2, ',', ' ') }}</td>
                            <td>{{ number_format((float) $log->unit_price, 2, ',', ' ') }}</td>
                            <td class="font-weight-bold">{{ number_format((float) $log->total_amount, 0, ',', ' ') }}</td>
                            <td>{{ number_format((float) $log->odometer, 0, ',', ' ') }}</td>
                            <td class="small">{{ $log->station_name ?: '—' }}<div class="text-muted">{{ $log->supplier?->name }}</div></td>
                            <td>
                                @if($log->is_full_tank)
                                    <span class="badge badge-success">{{ __('Complet') }}</span>
                                @else
                                    <span class="badge badge-secondary">{{ __('Partiel') }}</span>
                                @endif
                            </td>
                            <td class="text-right">
                                @can('fleet-fuel-manage')
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="modal" data-target="#edit-fuel-{{ $log->id }}"><i class="ti ti-edit"></i></button>
                                <form action="{{ route('fleet.fuel.destroy', $log) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer ce plein ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">{{ __('Aucun plein enregistré.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $logs->links() }}
        </div>
    </div>
</section>

@foreach($logs as $log)
<div class="modal fade" id="edit-fuel-{{ $log->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('fleet.fuel.update', $log) }}">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Modifier le plein') }} · {{ $log->vehicle?->plate_number }} · {{ $log->fueled_at?->format('d/m/Y') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body row">
                    <div class="col-md-6 form-group">
                        <label class="form-label">{{ __('Date / heure') }} *</label>
                        <input type="datetime-local" name="fueled_at" required class="form-control" value="{{ $log->fueled_at?->format('Y-m-d\TH:i') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="form-label">{{ __('Chauffeur') }}</label>
                        <select name="driver_id" class="form-control">
                            <option value="">{{ __('— Aucun —') }}</option>
                            @foreach($drivers as $driver)
                                <option value="{{ $driver->id }}" @selected((int) $log->driver_id === (int) $driver->id)>{{ $driver->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Litres') }} *</label>
                        <input type="number" step="0.01" min="0.01" name="liters" required class="form-control" value="{{ $log->liters }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Prix / litre') }} *</label>
                        <input type="number" step="0.0001" min="0" name="unit_price" required class="form-control" value="{{ $log->unit_price }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="form-label">{{ __('Montant total') }}</label>
                        <input type="number" step="0.01" min="0" name="total_amount" class="form-control" value="{{ $log->total_amount }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="form-label">{{ __('Station') }}</label>
                        <input type="text" name="station_name" class="form-control" value="{{ $log->station_name }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="form-label">{{ __('Fournisseur') }}</label>
                        <select name="supplier_id" class="form-control">
                            <option value="">{{ __('— Aucun —') }}</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected((int) $log->supplier_id === (int) $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="form-label">{{ __('Mode de paiement') }}</label>
                        <select name="payment_method" class="form-control">
                            <option value="">{{ __('— Aucun —') }}</option>
                            @foreach($paymentMethods as $key => $label)
                                <option value="{{ $key }}" @selected($log->payment_method === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="form-label">{{ __('Type de carburant') }} *</label>
                        <select name="fuel_type" class="form-control" required>
                            @foreach($fuelTypes as $fuel)
                                <option value="{{ $fuel->value }}" @selected($log->fuel_type === $fuel->value)>{{ $fuel->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 form-group">
                        <label class="form-label">{{ __('Notes') }}</label>
                        <textarea name="notes" rows="2" class="form-control">{{ $log->notes }}</textarea>
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="is_full_tank" value="0">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="full-{{ $log->id }}" name="is_full_tank" value="1" @checked($log->is_full_tank)>
                            <label class="custom-control-label" for="full-{{ $log->id }}">{{ __('Plein complet') }}</label>
                        </div>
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

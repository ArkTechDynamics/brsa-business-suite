@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-tool"></i> {{ __('Entretien & réparations') }}</h4>
            <small class="text-muted">{{ __('Ordres de travail, coûts et pièces') }}</small>
        </div>
    </div>

    @include('fleet::backend.partials.flashes')

    <div class="row mb-3">
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="text-muted small">{{ __('En attente') }}</div>
                <div class="h3 mb-0 font-weight-bold text-primary">{{ $stats['open'] }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="text-muted small">{{ __('En cours') }}</div>
                <div class="h3 mb-0 font-weight-bold text-warning">{{ $stats['in_progress'] }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="text-muted small">{{ __('Coût du mois (clôturés)') }}</div>
                <div class="h4 mb-0 font-weight-bold">{{ number_format($stats['month_cost'], 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
    </div>

    @can('fleet-maintenance-manage')
    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Nouvelle demande d\'entretien') }}</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('fleet.maintenance.store') }}" class="row">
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
                    <label class="form-label">{{ __('Type') }} *</label>
                    <select name="maintenance_type" class="form-control" required>
                        @foreach($types as $type)
                            <option value="{{ $type->value }}" @selected(old('maintenance_type', 'preventive') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Fournisseur / garage') }}</label>
                    <select name="supplier_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((int) old('supplier_id') === (int) $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Date de demande') }} *</label>
                    <input type="date" name="requested_at" required class="form-control" value="{{ old('requested_at', now()->format('Y-m-d')) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Date planifiée') }}</label>
                    <input type="date" name="scheduled_at" class="form-control" value="{{ old('scheduled_at') }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="form-label">{{ __('Kilométrage') }}</label>
                    <input type="number" step="0.1" min="0" name="odometer" class="form-control" value="{{ old('odometer') }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Pièces') }}</label>
                    <input type="number" step="0.01" min="0" name="parts_cost" class="form-control" value="{{ old('parts_cost', 0) }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Main-d\'œuvre') }}</label>
                    <input type="number" step="0.01" min="0" name="labor_cost" class="form-control" value="{{ old('labor_cost', 0) }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="form-label">{{ __('Autres') }}</label>
                    <input type="number" step="0.01" min="0" name="other_cost" class="form-control" value="{{ old('other_cost', 0) }}">
                </div>
                <div class="col-md-6 form-group">
                    <label class="form-label">{{ __('Diagnostic / description') }}</label>
                    <input type="text" name="diagnosis" class="form-control" value="{{ old('diagnosis') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <input type="text" name="notes" class="form-control" value="{{ old('notes') }}">
                </div>
                <div class="col-md-2 d-flex align-items-end form-group">
                    <button class="btn btn-info btn-block"><i class="ti ti-plus"></i> {{ __('Créer') }}</button>
                </div>
            </form>
        </div>
    </div>
    @endcan

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row mb-3">
                <div class="col-md-3 mb-2">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Code, diagnostic…') }}">
                </div>
                <div class="col-md-3 mb-2">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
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
                    <select name="vehicle_id" class="form-control">
                        <option value="">{{ __('Tous les véhicules') }}</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((int) request('vehicle_id') === (int) $vehicle->id)>{{ $vehicle->plate_number }} · {{ $vehicle->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-secondary btn-block" type="submit"><i class="ti ti-search"></i> {{ __('Filtrer') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Véhicule') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Dates') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-right">{{ __('Coût') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                        <tr>
                            <td><a href="{{ route('fleet.maintenance.show', $order) }}" class="font-weight-bold">{{ $order->code }}</a></td>
                            <td>
                                @if($order->vehicle)
                                <a href="{{ route('fleet.vehicles.show', $order->vehicle) }}">{{ $order->vehicle->plate_number }}</a>
                                @else
                                —
                                @endif
                                <div class="text-muted small">{{ $order->supplier?->name }}</div>
                            </td>
                            <td>{{ $order->typeLabel() }}</td>
                            <td class="small">
                                <div>{{ __('Demandé') }} : {{ $order->requested_at?->format('d/m/Y') }}</div>
                                <div class="text-muted">{{ __('Planifié') }} : {{ $order->scheduled_at?->format('d/m/Y') ?? '—' }}</div>
                            </td>
                            <td>@include('fleet::backend.partials.status-badge', ['status' => $order->status])</td>
                            <td class="text-right font-weight-bold">{{ number_format((float) $order->total_cost, 0, ',', ' ') }}</td>
                            <td class="text-right">
                                <a href="{{ route('fleet.maintenance.show', $order) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-eye"></i></a>
                                @can('fleet-maintenance-manage')
                                    @if($order->status === \Modules\Fleet\Enums\MaintenanceStatus::Requested)
                                    <form action="{{ route('fleet.maintenance.approve', $order) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-info" title="{{ __('Approuver') }}"><i class="ti ti-check"></i></button>
                                    </form>
                                    @endif
                                    @if(in_array($order->status, [\Modules\Fleet\Enums\MaintenanceStatus::Approved, \Modules\Fleet\Enums\MaintenanceStatus::Scheduled]))
                                    <form action="{{ route('fleet.maintenance.start', $order) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning" title="{{ __('Démarrer') }}"><i class="ti ti-player-play"></i></button>
                                    </form>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Aucun ordre d\'entretien.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $orders->links() }}
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-tool"></i> {{ $order->code }}
                @include('fleet::backend.partials.status-badge', ['status' => $order->status])
            </h4>
            <div class="text-muted">
                @if($order->vehicle)
                    <a href="{{ route('fleet.vehicles.show', $order->vehicle) }}">{{ $order->vehicle->plate_number }} · {{ $order->vehicle->code }}</a>
                @endif
                · {{ $order->typeLabel() }}
            </div>
        </div>
        <div class="d-flex">
            @can('fleet-maintenance-manage')
                @if($order->status === \Modules\Fleet\Enums\MaintenanceStatus::Requested)
                <form action="{{ route('fleet.maintenance.approve', $order) }}" method="POST" class="mr-2">
                    @csrf
                    <button class="btn btn-info"><i class="ti ti-check"></i> {{ __('Approuver') }}</button>
                </form>
                @endif
                @if(in_array($order->status, [\Modules\Fleet\Enums\MaintenanceStatus::Approved, \Modules\Fleet\Enums\MaintenanceStatus::Scheduled]))
                <form action="{{ route('fleet.maintenance.start', $order) }}" method="POST" class="mr-2">
                    @csrf
                    <button class="btn btn-warning"><i class="ti ti-player-play"></i> {{ __('Démarrer') }}</button>
                </form>
                @endif
                @if($order->status === \Modules\Fleet\Enums\MaintenanceStatus::Approved)
                <button type="button" class="btn btn-primary mr-2" data-toggle="modal" data-target="#schedule-order"><i class="ti ti-calendar"></i> {{ __('Planifier') }}</button>
                @endif
                @if($order->status === \Modules\Fleet\Enums\MaintenanceStatus::InProgress)
                <button type="button" class="btn btn-success mr-2" data-toggle="modal" data-target="#complete-order"><i class="ti ti-flag"></i> {{ __('Clôturer') }}</button>
                @endif
                @if($order->status->isOpen())
                <button type="button" class="btn btn-outline-danger" data-toggle="modal" data-target="#cancel-order"><i class="ti ti-x"></i> {{ __('Annuler') }}</button>
                @endif
            @endcan
            <a href="{{ route('fleet.maintenance.index') }}" class="btn btn-light ml-2">{{ __('Retour') }}</a>
        </div>
    </div>

    @include('fleet::backend.partials.flashes')

    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Détails de l\'ordre') }}</strong></div>
                <div class="card-body row small">
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Véhicule') }}</span><div class="font-weight-bold">{{ $order->vehicle?->plate_number ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Type') }}</span><div class="font-weight-bold">{{ $order->typeLabel() }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Fournisseur / garage') }}</span><div class="font-weight-bold">{{ $order->supplier?->name ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Date de demande') }}</span><div class="font-weight-bold">{{ $order->requested_at?->format('d/m/Y') ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Date planifiée') }}</span><div class="font-weight-bold">{{ $order->scheduled_at?->format('d/m/Y') ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Kilométrage') }}</span><div class="font-weight-bold">{{ $order->odometer !== null ? number_format((float) $order->odometer, 0, ',', ' ') : '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Démarré le') }}</span><div class="font-weight-bold">{{ $order->started_at?->format('d/m/Y H:i') ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Clôturé le') }}</span><div class="font-weight-bold">{{ $order->completed_at?->format('d/m/Y H:i') ?: '—' }}</div></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">{{ __('Approuvé par') }}</span><div class="font-weight-bold">{{ $order->approver?->name ?: '—' }}</div></div>
                    <div class="col-12 mb-2"><span class="text-muted">{{ __('Diagnostic') }}</span><div>{{ $order->diagnosis ?: '—' }}</div></div>
                    <div class="col-12"><span class="text-muted">{{ __('Notes') }}</span><div>{{ $order->notes ?: '—' }}</div></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Coûts') }}</strong></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Pièces') }}</span><span>{{ number_format((float) $order->parts_cost, 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Main-d\'œuvre') }}</span><span>{{ number_format((float) $order->labor_cost, 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Autres') }}</span><span>{{ number_format((float) $order->other_cost, 0, ',', ' ') }} FCFA</span></div>
                    <hr>
                    <div class="d-flex justify-content-between"><span class="font-weight-bold">{{ __('Total') }}</span><span class="font-weight-bold">{{ number_format((float) $order->total_cost, 0, ',', ' ') }} FCFA</span></div>
                    <div class="mt-2 small text-muted">
                        {{ __('Dépense liée') }} : {{ $order->expense_id ? '#' . $order->expense_id : '—' }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7 mb-3">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Pièces et main-d\'œuvre') }}</strong>
                    <span class="text-muted small">{{ $order->items->count() }} {{ __('ligne(s)') }}</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>{{ __('Type') }}</th><th>{{ __('Description') }}</th><th class="text-right">{{ __('Qté') }}</th><th class="text-right">{{ __('P.U.') }}</th><th class="text-right">{{ __('Total') }}</th><th></th></tr></thead>
                            <tbody>
                            @forelse($order->items as $item)
                                <tr>
                                    <td>@include('fleet::backend.partials.status-badge', ['status' => $item->item_type])</td>
                                    <td>{{ $item->description }}</td>
                                    <td class="text-right">{{ number_format((float) $item->quantity, 2, ',', ' ') }}</td>
                                    <td class="text-right">{{ number_format((float) $item->unit_price, 0, ',', ' ') }}</td>
                                    <td class="text-right font-weight-bold">{{ number_format((float) $item->total, 0, ',', ' ') }}</td>
                                    <td class="text-right">
                                        @can('fleet-maintenance-manage')
                                        <form action="{{ route('fleet.maintenance.items.destroy', [$order, $item]) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer cette ligne ?') }}')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">{{ __('Aucune ligne détaillée : les coûts saisis manuellement sont utilisés.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    @can('fleet-maintenance-manage')
                        @if($order->status->isOpen())
                        <form action="{{ route('fleet.maintenance.items.store', $order) }}" method="POST" class="row">
                            @csrf
                            <div class="col-md-3 form-group">
                                <select name="item_type" class="form-control form-control-sm">
                                    @foreach($itemTypes as $itemType)
                                        <option value="{{ $itemType->value }}">{{ $itemType->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <input type="text" name="description" required class="form-control form-control-sm" placeholder="{{ __('Description') }}">
                            </div>
                            <div class="col-md-2 form-group">
                                <input type="number" step="0.01" min="0.01" name="quantity" required class="form-control form-control-sm" value="1" placeholder="{{ __('Qté') }}">
                            </div>
                            <div class="col-md-2 form-group">
                                <input type="number" step="0.01" min="0" name="unit_price" required class="form-control form-control-sm" placeholder="{{ __('P.U.') }}">
                            </div>
                            <div class="col-md-1 form-group">
                                <button class="btn btn-sm btn-info btn-block"><i class="ti ti-plus"></i></button>
                            </div>
                        </form>
                        @endif
                    @endcan
                </div>
            </div>
        </div>

        @can('fleet-maintenance-manage')
        @if($order->status->isOpen())
        <div class="col-lg-5 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Mettre à jour l\'ordre') }}</strong></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('fleet.maintenance.update', $order) }}">
                        @csrf @method('PUT')
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="form-label">{{ __('Type') }} *</label>
                                <select name="maintenance_type" class="form-control" required>
                                    @foreach(\Modules\Fleet\Enums\MaintenanceType::cases() as $type)
                                        <option value="{{ $type->value }}" @selected($order->maintenance_type === $type)>{{ $type->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="form-label">{{ __('Date planifiée') }}</label>
                                <input type="date" name="scheduled_at" class="form-control" value="{{ $order->scheduled_at?->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="form-label">{{ __('Date de demande') }} *</label>
                                <input type="date" name="requested_at" required class="form-control" value="{{ $order->requested_at?->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="form-label">{{ __('Kilométrage') }}</label>
                                <input type="number" step="0.1" min="0" name="odometer" class="form-control" value="{{ $order->odometer }}">
                            </div>
                            <div class="col-md-12 form-group">
                                <label class="form-label">{{ __('Diagnostic') }}</label>
                                <textarea name="diagnosis" rows="2" class="form-control">{{ $order->diagnosis }}</textarea>
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="form-label">{{ __('Pièces') }}</label>
                                <input type="number" step="0.01" min="0" name="parts_cost" class="form-control" value="{{ $order->parts_cost }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="form-label">{{ __('Main-d\'œuvre') }}</label>
                                <input type="number" step="0.01" min="0" name="labor_cost" class="form-control" value="{{ $order->labor_cost }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="form-label">{{ __('Autres') }}</label>
                                <input type="number" step="0.01" min="0" name="other_cost" class="form-control" value="{{ $order->other_cost }}">
                            </div>
                            <div class="col-12">
                                <button class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ __('Enregistrer') }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif
        @endcan
    </div>
</section>

@can('fleet-maintenance-manage')
@if($order->status === \Modules\Fleet\Enums\MaintenanceStatus::Approved)
<div class="modal fade" id="schedule-order" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('fleet.maintenance.schedule', $order) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Planifier l\'entretien') }} · {{ $order->code }}</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">{{ __('Date planifiée') }} *</label>
                        <input type="date" name="scheduled_at" required class="form-control" value="{{ $order->scheduled_at?->format('Y-m-d') ?? now()->addDays(3)->format('Y-m-d') }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('Annuler') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('Planifier') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if($order->status === \Modules\Fleet\Enums\MaintenanceStatus::InProgress)
<div class="modal fade" id="complete-order" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('fleet.maintenance.complete', $order) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Clôturer l\'entretien') }} · {{ $order->code }}</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">{{ __('Kilométrage à la clôture') }}</label>
                        <input type="number" step="0.1" min="0" name="odometer" class="form-control" value="{{ $order->vehicle?->odometer }}">
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="form-label">{{ __('Pièces') }}</label>
                            <input type="number" step="0.01" min="0" name="parts_cost" class="form-control" value="{{ $order->parts_cost }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="form-label">{{ __('Main-d\'œuvre') }}</label>
                            <input type="number" step="0.01" min="0" name="labor_cost" class="form-control" value="{{ $order->labor_cost }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="form-label">{{ __('Autres') }}</label>
                            <input type="number" step="0.01" min="0" name="other_cost" class="form-control" value="{{ $order->other_cost }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ __('Diagnostic final') }}</label>
                        <textarea name="diagnosis" rows="2" class="form-control">{{ $order->diagnosis }}</textarea>
                    </div>
                    <p class="text-muted small mb-0">{{ __('À la clôture : mise à jour du kilométrage, de la prochaine échéance d\'entretien et remise en disponibilité du véhicule.') }}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('Annuler') }}</button>
                    <button type="submit" class="btn btn-success">{{ __('Clôturer') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if($order->status->isOpen())
<div class="modal fade" id="cancel-order" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('fleet.maintenance.cancel', $order) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Annuler l\'ordre') }} · {{ $order->code }}</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">{{ __('Motif d\'annulation') }}</label>
                        <textarea name="cancel_reason" rows="2" class="form-control"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('Retour') }}</button>
                    <button type="submit" class="btn btn-danger">{{ __('Annuler l\'ordre') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endcan
@endsection

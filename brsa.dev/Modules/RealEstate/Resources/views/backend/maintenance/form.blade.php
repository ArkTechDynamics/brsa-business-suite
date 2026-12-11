@extends('backend.layout.main')

@section('content')
@php($m = $maintenance ?? null)
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-tool"></i> {{ $m ? __('Modifier la demande #' . $m->id) : __('Nouvelle demande de maintenance') }}</h4>
        <a href="{{ route('realestate.maintenance.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    @include('realestate::backend.partials.alerts')

    <form method="POST" action="{{ $m ? route('realestate.maintenance.update', $m) : route('realestate.maintenance.store') }}">
        @csrf
        @if($m) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Demande') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-5">
                    <label class="form-label">{{ __('Lot') }} *</label>
                    <select name="unit_id" class="form-control" required>
                        <option value="">{{ __('— Choisir un lot —') }}</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}" @selected((int) old('unit_id', $m?->unit_id) === (int) $unit->id)>{{ $unit->property?->name }} · {{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Bail') }}</label>
                    <select name="lease_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($leases as $lease)
                            <option value="{{ $lease->id }}" @selected((int) old('lease_id', $m?->lease_id) === (int) $lease->id)>{{ $lease->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Locataire') }}</label>
                    <select name="tenant_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($tenants as $tenant)
                            <option value="{{ $tenant->id }}" @selected((int) old('tenant_id', $m?->tenant_id) === (int) $tenant->id)>{{ $tenant->company_name ?: $tenant->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label">{{ __('Titre') }} *</label>
                    <input type="text" name="title" class="form-control" required value="{{ old('title', $m?->title) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Date de signalement') }} *</label>
                    <input type="date" name="reported_at" class="form-control" required value="{{ old('reported_at', $m?->reported_at?->format('Y-m-d') ?? date('Y-m-d')) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Description') }} *</label>
                    <textarea name="description" rows="3" class="form-control" required>{{ old('description', $m?->description) }}</textarea>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Traitement et coûts') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Priorité') }} *</label>
                    <select name="priority" class="form-control" required>
                        @foreach($priorities as $key => $label)
                            <option value="{{ $key }}" @selected(old('priority', $m?->priority ?? 'medium') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Statut') }} *</label>
                    <select name="status" class="form-control" required>
                        @foreach(['reported' => __('Signalé'), 'approved' => __('Approuvé'), 'in_progress' => __('En cours'), 'completed' => __('Terminé'), 'cancelled' => __('Annulé')] as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $m?->status ?? 'reported') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Prestataire') }}</label>
                    <select name="assigned_supplier_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((int) old('assigned_supplier_id', $m?->assigned_supplier_id) === (int) $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Terminé le') }}</label>
                    <input type="date" name="completed_at" class="form-control" value="{{ old('completed_at', $m?->completed_at?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Coût estimé') }}</label>
                    <input type="number" step="0.01" min="0" name="estimated_cost" class="form-control" value="{{ old('estimated_cost', $m?->estimated_cost) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Coût réel') }}</label>
                    <input type="number" step="0.01" min="0" name="actual_cost" class="form-control" value="{{ old('actual_cost', $m?->actual_cost) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Dépense liée (ID)') }}</label>
                    <input type="number" min="0" name="expense_id" class="form-control" value="{{ old('expense_id', $m?->expense_id) }}">
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $m ? __('Mettre à jour') : __('Enregistrer la demande') }}</button>
        </div>
    </form>
</section>
@endsection

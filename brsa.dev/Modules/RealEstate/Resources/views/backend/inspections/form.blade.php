@extends('backend.layout.main')

@section('content')
@php($i = $inspection ?? null)
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-clipboard-check"></i> {{ $i ? __('Modifier l\'état des lieux') : __('Nouvel état des lieux') }}</h4>
        <a href="{{ $i ? route('realestate.inspections.show', $i) : route('realestate.inspections.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    @include('realestate::backend.partials.alerts')

    <form method="POST" action="{{ $i ? route('realestate.inspections.update', $i) : route('realestate.inspections.store') }}">
        @csrf
        @if($i) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Contexte') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('Bail') }} *</label>
                    <select name="lease_id" class="form-control" required>
                        <option value="">{{ __('— Choisir un bail —') }}</option>
                        @foreach($leases as $lease)
                            <option value="{{ $lease->id }}" @selected((int) old('lease_id', $selectedLeaseId) === (int) $lease->id)>
                                {{ $lease->code }} · {{ $lease->unit?->name }} · {{ $lease->tenant?->displayName() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Type') }} *</label>
                    <select name="inspection_type" class="form-control" required>
                        @foreach($inspectionTypes as $key => $label)
                            <option value="{{ $key }}" @selected(old('inspection_type', $i?->inspection_type ?? 'move_in') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Date') }} *</label>
                    <input type="date" name="inspection_date" class="form-control" required value="{{ old('inspection_date', $i?->inspection_date?->format('Y-m-d') ?? date('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Inspecteur') }}</label>
                    <select name="inspector_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" @selected((int) old('inspector_id', $i?->inspector_id) === (int) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Statut') }} *</label>
                    <select name="status" class="form-control" required>
                        <option value="draft" @selected(old('status', $i?->status ?? 'draft') === 'draft')>{{ __('Brouillon') }}</option>
                        <option value="completed" @selected(old('status', $i?->status) === 'completed')>{{ __('Réalisé') }}</option>
                        <option value="validated" @selected(old('status', $i?->status) === 'validated')>{{ __('Validé') }}</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Retenue sur dépôt') }}</label>
                    <input type="number" step="0.01" min="0" name="deposit_deduction_amount" class="form-control" value="{{ old('deposit_deduction_amount', $i?->deposit_deduction_amount ?? 0) }}">
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Relevés de compteurs') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">{{ __('Eau') }}</label>
                    <input type="number" step="0.01" min="0" name="meter_water" class="form-control" value="{{ old('meter_water', $i?->meter_readings['water'] ?? '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Électricité') }}</label>
                    <input type="number" step="0.01" min="0" name="meter_electricity" class="form-control" value="{{ old('meter_electricity', $i?->meter_readings['electricity'] ?? '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Gaz') }}</label>
                    <input type="number" step="0.01" min="0" name="meter_gas" class="form-control" value="{{ old('meter_gas', $i?->meter_readings['gas'] ?? '') }}">
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Constats et dégradations') }}</strong></div>
            <div class="card-body">
                <textarea name="condition_notes" rows="5" class="form-control">{{ old('condition_notes', $i?->condition_notes['general'] ?? '') }}</textarea>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $i ? __('Mettre à jour') : __('Enregistrer') }}</button>
        </div>
    </form>
</section>
@endsection

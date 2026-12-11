@extends('backend.layout.main')

@section('content')
@php($m = $mandate ?? null)
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-file-certificate"></i> {{ $m ? __('Modifier le mandat') : __('Nouveau mandat') }}</h4>
        <a href="{{ $m ? route('realestate.mandates.show', $m) : route('realestate.mandates.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    @include('realestate::backend.partials.alerts')

    <form method="POST" action="{{ $m ? route('realestate.mandates.update', $m) : route('realestate.mandates.store') }}">
        @csrf
        @if($m) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Objet du mandat') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Code') }}</label>
                    <input type="text" name="code" class="form-control" value="{{ old('code', $m?->code) }}" placeholder="{{ __('Généré automatiquement') }}">
                </div>
                <div class="col-md-5">
                    <label class="form-label">{{ __('Propriétaire') }} *</label>
                    <select name="owner_id" class="form-control" required>
                        <option value="">{{ __('— Choisir —') }}</option>
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}" @selected((int) old('owner_id', $m?->owner_id) === (int) $owner->id)>{{ $owner->company_name ?: $owner->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Type de mandat') }} *</label>
                    <select name="mandate_type" class="form-control" required>
                        @foreach($mandateTypes as $key => $label)
                            <option value="{{ $key }}" @selected(old('mandate_type', $m?->mandate_type ?? 'management') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Bien') }}</label>
                    <select name="property_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($properties as $property)
                            <option value="{{ $property->id }}" @selected((int) old('property_id', $m?->property_id) === (int) $property->id)>{{ $property->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Lot') }}</label>
                    <select name="unit_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}" @selected((int) old('unit_id', $m?->unit_id) === (int) $unit->id)>{{ $unit->property?->name }} · {{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Honoraires et durée') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Type d\'honoraires') }} *</label>
                    <select name="commission_type" class="form-control" required>
                        <option value="percentage" @selected(old('commission_type', $m?->commission_type ?? 'percentage') === 'percentage')>{{ __('Pourcentage') }}</option>
                        <option value="fixed" @selected(old('commission_type', $m?->commission_type) === 'fixed')>{{ __('Montant fixe') }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Taux (%)') }}</label>
                    <input type="number" step="0.0001" min="0" max="100" name="commission_rate" class="form-control" value="{{ old('commission_rate', $m?->commission_rate !== null ? (float) $m->commission_rate * 100 : '') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Montant fixe') }}</label>
                    <input type="number" step="0.01" min="0" name="commission_fixed_amount" class="form-control" value="{{ old('commission_fixed_amount', $m?->commission_fixed_amount) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Statut') }} *</label>
                    <select name="status" class="form-control" required>
                        @foreach(['draft' => __('Brouillon'), 'active' => __('Actif'), 'expired' => __('Expiré'), 'terminated' => __('Résilié'), 'completed' => __('Réalisé')] as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $m?->status ?? 'draft') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Début') }} *</label>
                    <input type="date" name="start_date" class="form-control" required value="{{ old('start_date', $m?->start_date?->format('Y-m-d') ?? date('Y-m-d')) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Fin') }}</label>
                    <input type="date" name="end_date" class="form-control" value="{{ old('end_date', $m?->end_date?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Date de signature') }}</label>
                    <input type="date" name="signed_at" class="form-control" value="{{ old('signed_at', $m?->signed_at?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check">
                        <input type="checkbox" name="is_exclusive" value="1" class="form-check-input" id="is_exclusive" @checked(old('is_exclusive', $m?->is_exclusive))>
                        <label class="form-check-label" for="is_exclusive">{{ __('Mandat exclusif') }}</label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <textarea name="notes" rows="3" class="form-control">{{ old('notes', $m?->notes) }}</textarea>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $m ? __('Mettre à jour') : __('Créer le mandat') }}</button>
        </div>
    </form>
</section>
@endsection

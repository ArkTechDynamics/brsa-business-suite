@extends('backend.layout.main')

@section('content')
@php($u = $unit ?? null)
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0"><i class="ti ti-door"></i> {{ $u ? __('Modifier le lot') : __('Nouveau lot') }}</h4>
            <small class="text-muted">{{ $property->code }} · {{ $property->name }}</small>
        </div>
        <a href="{{ route('realestate.properties.show', $property) }}" class="btn btn-light">{{ __('Retour au bien') }}</a>
    </div>

    @include('realestate::backend.partials.alerts')

    <form method="POST" action="{{ $u ? route('realestate.units.update', $u) : route('realestate.units.store', $property) }}">
        @csrf
        @if($u) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Caractéristiques du lot') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-2">
                    <label class="form-label">{{ __('Code') }} *</label>
                    <input type="text" name="code" class="form-control" required value="{{ old('code', $u?->code) }}" placeholder="A1">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Nom') }} *</label>
                    <input type="text" name="name" class="form-control" required value="{{ old('name', $u?->name) }}" placeholder="{{ __('Appartement 3B') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Type') }} *</label>
                    <select name="unit_type" class="form-control" required>
                        @foreach($unitTypes as $key => $label)
                            <option value="{{ $key }}" @selected(old('unit_type', $u?->unit_type ?? 'apartment') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Statut') }} *</label>
                    <select name="status" class="form-control" required>
                        @foreach($unitStatuses as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $u?->status ?? 'available') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Étage') }}</label>
                    <input type="text" name="floor" class="form-control" value="{{ old('floor', $u?->floor) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Surface (m²)') }}</label>
                    <input type="number" step="0.01" min="0" name="area_sqm" class="form-control" value="{{ old('area_sqm', $u?->area_sqm) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Pièces') }}</label>
                    <input type="number" min="0" name="rooms" class="form-control" value="{{ old('rooms', $u?->rooms ?? 0) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Salles d\'eau') }}</label>
                    <input type="number" min="0" name="bathrooms" class="form-control" value="{{ old('bathrooms', $u?->bathrooms ?? 0) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Capacité') }}</label>
                    <input type="number" min="0" name="capacity" class="form-control" value="{{ old('capacity', $u?->capacity) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Prix de vente') }}</label>
                    <input type="number" step="0.01" min="0" name="sale_price" class="form-control" value="{{ old('sale_price', $u?->sale_price) }}">
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Loyer et garanties') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">{{ __('Loyer mensuel') }} *</label>
                    <input type="number" step="0.01" min="0" name="rent_amount" class="form-control" required value="{{ old('rent_amount', $u?->rent_amount ?? 0) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Charges mensuelles') }}</label>
                    <input type="number" step="0.01" min="0" name="charges_amount" class="form-control" value="{{ old('charges_amount', $u?->charges_amount ?? 0) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Dépôt de garantie') }}</label>
                    <input type="number" step="0.01" min="0" name="deposit_amount" class="form-control" value="{{ old('deposit_amount', $u?->deposit_amount ?? 0) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Description') }}</label>
                    <textarea name="description" rows="3" class="form-control">{{ old('description', $u?->description) }}</textarea>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $u ? __('Mettre à jour') : __('Ajouter le lot') }}</button>
        </div>
    </form>
</section>
@endsection

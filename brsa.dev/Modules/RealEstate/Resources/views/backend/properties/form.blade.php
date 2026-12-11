@extends('backend.layout.main')

@section('content')
@php($p = $property ?? null)
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-building"></i> {{ $p ? __('Modifier le bien') : __('Nouveau bien immobilier') }}</h4>
        <a href="{{ $p ? route('realestate.properties.show', $p) : route('realestate.properties.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    @include('realestate::backend.partials.alerts')

    <form method="POST" action="{{ $p ? route('realestate.properties.update', $p) : route('realestate.properties.store') }}">
        @csrf
        @if($p) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Informations générales') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Code') }}</label>
                    <input type="text" name="code" class="form-control" value="{{ old('code', $p?->code) }}" placeholder="{{ __('Généré automatiquement') }}">
                </div>
                <div class="col-md-5">
                    <label class="form-label">{{ __('Nom du bien') }} *</label>
                    <input type="text" name="name" class="form-control" required value="{{ old('name', $p?->name) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Propriétaire') }} *</label>
                    <select name="owner_id" class="form-control" required>
                        <option value="">{{ __('— Choisir —') }}</option>
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}" @selected((int) old('owner_id', $p?->owner_id) === (int) $owner->id)>{{ $owner->company_name ?: $owner->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Type') }} *</label>
                    <select name="property_type" class="form-control" required>
                        @foreach($propertyTypes as $key => $label)
                            <option value="{{ $key }}" @selected(old('property_type', $p?->property_type ?? 'building') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Ville') }} *</label>
                    <input type="text" name="city" class="form-control" required value="{{ old('city', $p?->city ?? config('realestate.default_city')) }}">
                </div>
                <div class="col-md-5">
                    <label class="form-label">{{ __('Quartier') }}</label>
                    <input type="text" name="district" class="form-control" value="{{ old('district', $p?->district) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Adresse') }} *</label>
                    <input type="text" name="address" class="form-control" required value="{{ old('address', $p?->address) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Pays') }}</label>
                    <select name="country_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($countries as $country)
                            <option value="{{ $country->id }}" @selected((int) old('country_id', $p?->country_id) === (int) $country->id)>{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Latitude') }}</label>
                    <input type="number" step="0.0000001" name="latitude" class="form-control" value="{{ old('latitude', $p?->latitude) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Longitude') }}</label>
                    <input type="number" step="0.0000001" name="longitude" class="form-control" value="{{ old('longitude', $p?->longitude) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Année de construction') }}</label>
                    <input type="number" name="year_built" class="form-control" value="{{ old('year_built', $p?->year_built) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Valeur vénale') }}</label>
                    <input type="number" step="0.01" min="0" name="sale_price" class="form-control" value="{{ old('sale_price', $p?->sale_price) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Description') }}</label>
                    <textarea name="description" rows="3" class="form-control">{{ old('description', $p?->description) }}</textarea>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Statut et publication') }}</strong></div>
            <div class="card-body row g-3 align-items-center">
                <div class="col-md-4">
                    <label class="form-label">{{ __('Statut') }} *</label>
                    <select name="status" class="form-control" required>
                        <option value="draft" @selected(old('status', $p?->status ?? 'active') === 'draft')>{{ __('Brouillon') }}</option>
                        <option value="active" @selected(old('status', $p?->status ?? 'active') === 'active')>{{ __('Actif') }}</option>
                        <option value="inactive" @selected(old('status', $p?->status) === 'inactive')>{{ __('Inactif') }}</option>
                        <option value="archived" @selected(old('status', $p?->status) === 'archived')>{{ __('Archivé') }}</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <div class="form-check mt-4">
                        <input type="checkbox" name="is_published" value="1" class="form-check-input" id="is_published" @checked(old('is_published', $p?->is_published))>
                        <label class="form-check-label" for="is_published">{{ __('Publier sur le site public (biens disponibles)') }}</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $p ? __('Mettre à jour') : __('Créer le bien') }}</button>
        </div>
    </form>
</section>
@endsection

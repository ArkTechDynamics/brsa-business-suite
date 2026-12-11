@extends('backend.layout.main')

@section('content')
@php($o = $owner ?? null)
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-users"></i> {{ $o ? __('Modifier le propriétaire') : __('Nouveau propriétaire') }}</h4>
        <a href="{{ $o ? route('realestate.owners.show', $o) : route('realestate.owners.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    @include('realestate::backend.partials.alerts')

    <form method="POST" action="{{ $o ? route('realestate.owners.update', $o) : route('realestate.owners.store') }}">
        @csrf
        @if($o) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Identité') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Code') }}</label>
                    <input type="text" name="code" class="form-control" value="{{ old('code', $o?->code) }}" placeholder="{{ __('Généré automatiquement') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Type') }} *</label>
                    <select name="owner_type" class="form-control" required>
                        @foreach($ownerTypes as $key => $label)
                            <option value="{{ $key }}" @selected(old('owner_type', $o?->owner_type ?? 'individual') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Compte client (socle)') }}</label>
                    <select name="customer_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((int) old('customer_id', $o?->customer_id) === (int) $customer->id)>{{ $customer->company_name ?: $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Statut') }} *</label>
                    <select name="status" class="form-control" required>
                        <option value="active" @selected(old('status', $o?->status ?? 'active') === 'active')>{{ __('Actif') }}</option>
                        <option value="inactive" @selected(old('status', $o?->status) === 'inactive')>{{ __('Inactif') }}</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Nom') }} *</label>
                    <input type="text" name="name" class="form-control" required value="{{ old('name', $o?->name) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Raison sociale') }}</label>
                    <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $o?->company_name) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Téléphone') }} *</label>
                    <input type="text" name="phone" class="form-control" required value="{{ old('phone', $o?->phone) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('E-mail') }}</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $o?->email) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('NINEA / N° fiscal') }}</label>
                    <input type="text" name="tax_id" class="form-control" value="{{ old('tax_id', $o?->tax_id) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Pièce d\'identité') }}</label>
                    <input type="text" name="id_number" class="form-control" value="{{ old('id_number', $o?->id_number) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Pays') }}</label>
                    <select name="country_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($countries as $country)
                            <option value="{{ $country->id }}" @selected((int) old('country_id', $o?->country_id) === (int) $country->id)>{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Ville') }}</label>
                    <input type="text" name="city" class="form-control" value="{{ old('city', $o?->city ?? config('realestate.default_city')) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Adresse') }}</label>
                    <input type="text" name="address" class="form-control" value="{{ old('address', $o?->address) }}">
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Coordonnées bancaires') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">{{ __('Banque') }}</label>
                    <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $o?->bank_name) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Compte bancaire') }}</label>
                    <input type="text" name="bank_account" class="form-control" value="{{ old('bank_account', $o?->bank_account) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">IBAN / RIB</label>
                    <input type="text" name="iban" class="form-control" value="{{ old('iban', $o?->iban) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <textarea name="notes" rows="3" class="form-control">{{ old('notes', $o?->notes) }}</textarea>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $o ? __('Mettre à jour') : __('Créer le propriétaire') }}</button>
        </div>
    </form>
</section>
@endsection

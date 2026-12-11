@extends('backend.layout.main')

@section('content')
@php($t = $tenant ?? null)
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-user-check"></i> {{ $t ? __('Modifier le locataire') : __('Nouveau locataire') }}</h4>
        <a href="{{ $t ? route('realestate.tenants.show', $t) : route('realestate.tenants.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    @include('realestate::backend.partials.alerts')

    <form method="POST" action="{{ $t ? route('realestate.tenants.update', $t) : route('realestate.tenants.store') }}">
        @csrf
        @if($t) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Identité du locataire') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Code') }}</label>
                    <input type="text" name="code" class="form-control" value="{{ old('code', $t?->code) }}" placeholder="{{ __('Généré automatiquement') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Type') }} *</label>
                    <select name="tenant_type" class="form-control" required>
                        @foreach($tenantTypes as $key => $label)
                            <option value="{{ $key }}" @selected(old('tenant_type', $t?->tenant_type ?? 'individual') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Compte client (socle)') }}</label>
                    <select name="customer_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((int) old('customer_id', $t?->customer_id) === (int) $customer->id)>{{ $customer->company_name ?: $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Statut') }} *</label>
                    <select name="status" class="form-control" required>
                        <option value="active" @selected(old('status', $t?->status ?? 'active') === 'active')>{{ __('Actif') }}</option>
                        <option value="blacklisted" @selected(old('status', $t?->status) === 'blacklisted')>{{ __('Liste noire') }}</option>
                        <option value="inactive" @selected(old('status', $t?->status) === 'inactive')>{{ __('Inactif') }}</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Nom') }} *</label>
                    <input type="text" name="name" class="form-control" required value="{{ old('name', $t?->name) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Raison sociale') }}</label>
                    <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $t?->company_name) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Téléphone') }} *</label>
                    <input type="text" name="phone" class="form-control" required value="{{ old('phone', $t?->phone) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('E-mail') }}</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $t?->email) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('NINEA / N° fiscal') }}</label>
                    <input type="text" name="tax_id" class="form-control" value="{{ old('tax_id', $t?->tax_id) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Pièce d\'identité') }}</label>
                    <input type="text" name="id_number" class="form-control" value="{{ old('id_number', $t?->id_number) }}">
                </div>
                <div class="col-md-8">
                    <label class="form-label">{{ __('Adresse') }}</label>
                    <input type="text" name="address" class="form-control" value="{{ old('address', $t?->address) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Notes internes') }}</label>
                    <textarea name="notes" rows="3" class="form-control">{{ old('notes', $t?->notes) }}</textarea>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $t ? __('Mettre à jour') : __('Créer le locataire') }}</button>
        </div>
    </form>
</section>
@endsection

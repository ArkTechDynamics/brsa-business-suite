@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    @include('portal::portal.partials.nav')
    @include('portal::portal.partials.flash')

    <div class="mb-3">
        <h4 class="mb-0"><i class="ti ti-user"></i> {{ __('Mon profil') }}</h4>
        <small class="text-muted">{{ __('Mettez à jour vos coordonnées') }}</small>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('portal.profile.update') }}">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label for="name">{{ __('Nom') }} <span class="text-danger">*</span></label>
                            <input id="name" type="text" name="name" class="form-control" maxlength="191"
                                   value="{{ old('name', $customer->name) }}" required>
                        </div>
                        <div class="form-group">
                            <label for="email">{{ __('E-mail') }} <span class="text-danger">*</span></label>
                            <input id="email" type="email" name="email" class="form-control" maxlength="191"
                                   value="{{ old('email', $customer->email) }}" required>
                        </div>
                        <div class="form-group">
                            <label for="phone_number">{{ __('Téléphone') }}</label>
                            <input id="phone_number" type="text" name="phone_number" class="form-control" maxlength="191"
                                   value="{{ old('phone_number', $customer->phone_number) }}">
                        </div>
                        <button type="submit" class="btn btn-info"><i class="ti ti-check"></i> {{ __('Enregistrer') }}</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Informations du compte') }}</h5></div>
                <div class="card-body">
                    <p class="mb-2"><span class="text-muted">{{ __('Société') }} :</span> {{ $customer->company_name ?: '—' }}</p>
                    <p class="mb-2"><span class="text-muted">{{ __('Identifiant client') }} :</span> #{{ $customer->id }}</p>
                    <p class="mb-2"><span class="text-muted">{{ __('Solde dû') }} :</span> @include('portal::portal.partials.money', ['amount' => max(0, (float) $customer->opening_balance)])</p>
                    <p class="mb-0 small text-muted">{{ __('Pour modifier votre raison sociale ou vos informations fiscales, contactez BRSA.') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

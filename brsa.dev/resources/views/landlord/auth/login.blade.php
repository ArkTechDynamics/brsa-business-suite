@extends('landlord.layout')

@section('title', __('Connexion'))

@section('content')
<div class="ll-login">
    <div class="ll-card">
        <img src="{{ asset('logo/brsa-official-logo.png') }}" alt="BRSAFRICA">
        <h1>{{ __('Administration centrale') }}</h1>
        <p class="muted">{{ __('Accès réservé à l\'équipe BRSAFRICA.') }}</p>

        <form method="POST" action="{{ route('landlord.login.post') }}">
            @csrf
            <label>{{ __('E-mail') }}
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </label>
            <label>{{ __('Mot de passe') }}
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button type="submit" class="btn btn-primary">{{ __('Se connecter') }}</button>
        </form>
    </div>
    <p class="muted" style="text-align:center;margin-top:14px;font-size:12px">
        {{ __('Espace séparé des portails clients et des utilisateurs des entreprises.') }}
    </p>
</div>
@endsection

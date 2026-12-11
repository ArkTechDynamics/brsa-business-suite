@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-building"></i> {{ __('Nouveau chantier') }}</h4>
        <a href="{{ route('construction.sites.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    <form method="POST" action="{{ route('construction.sites.store') }}">
        @csrf
        @include('construction::backend.sites._form')
        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ __('Créer le chantier') }}</button>
        </div>
    </form>
</section>
@endsection

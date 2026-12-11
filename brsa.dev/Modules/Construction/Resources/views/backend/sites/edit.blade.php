@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-building"></i> {{ __('Modifier le chantier') }} · {{ $site->code }}</h4>
        <a href="{{ route('construction.sites.show', $site) }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    <form method="POST" action="{{ route('construction.sites.update', $site) }}">
        @csrf
        @method('PUT')
        @include('construction::backend.sites._form')
        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ __('Mettre à jour') }}</button>
        </div>
    </form>
</section>
@endsection

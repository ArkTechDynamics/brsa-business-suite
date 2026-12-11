@extends('backend.layout.main')

@section('content')
@php($l = $lead ?? null)
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-user-search"></i> {{ $l ? __('Modifier le prospect') : __('Nouveau prospect') }}</h4>
        <a href="{{ $l ? route('crm.leads.show', $l) : route('crm.leads.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $l ? route('crm.leads.update', $l) : route('crm.leads.store') }}">
        @csrf
        @if($l) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Coordonnées du prospect') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">{{ __('Nom du prospect / de l\'affaire') }} *</label>
                    <input type="text" name="name" class="form-control" required value="{{ old('name', $l?->name) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Société') }}</label>
                    <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $l?->company_name) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Personne de contact') }}</label>
                    <input type="text" name="contact_name" class="form-control" value="{{ old('contact_name', $l?->contact_name) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Email') }}</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $l?->email) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Téléphone') }}</label>
                    <input type="text" name="phone" class="form-control" placeholder="+221…" value="{{ old('phone', $l?->phone) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('WhatsApp') }}</label>
                    <input type="text" name="whatsapp" class="form-control" placeholder="+221…" value="{{ old('whatsapp', $l?->whatsapp) }}">
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Qualification') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Source') }}</label>
                    <select name="source_id" class="form-control">
                        <option value="">{{ __('— Aucune —') }}</option>
                        @foreach($sources as $source)
                            <option value="{{ $source->id }}" @selected((int) old('source_id', $l?->source_id) === (int) $source->id)>{{ $source->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Responsable') }}</label>
                    <select name="owner_id" class="form-control">
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}" @selected((int) old('owner_id', $l?->owner_id ?? auth()->id()) === (int) $owner->id)>{{ $owner->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Statut') }}</label>
                    @if($l?->isConverted())
                        <input type="text" class="form-control" value="{{ $l->statusLabel() }}" disabled>
                    @else
                        <select name="status" class="form-control">
                            @foreach($statuses as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', $l?->status ?? 'new') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Score') }}</label>
                    <input type="number" name="score" min="0" max="1000" class="form-control" value="{{ old('score', $l?->score) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <textarea name="notes" rows="3" class="form-control">{{ old('notes', $l?->notes) }}</textarea>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input type="checkbox" name="allow_duplicate" value="1" id="allow-duplicate" class="form-check-input" @checked(old('allow_duplicate'))>
                        <label class="form-check-label" for="allow-duplicate">{{ __('Créer / enregistrer malgré un doublon potentiel (email ou téléphone)') }}</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $l ? __('Mettre à jour') : __('Créer le prospect') }}</button>
        </div>
    </form>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-search"></i> {{ __('Recherche GED') }}</h4>
            <small class="text-muted">{{ __('Plein texte et filtres sur les documents accessibles') }}</small>
        </div>
        <a href="{{ route('dms.documents.index') }}" class="btn btn-light">{{ __('Explorateur') }}</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('dms.documents.search') }}" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm"
                           placeholder="{{ __('Titre, description, nom de fichier, texte OCR…') }}">
                </div>
                <div class="col-md-2">
                    <select name="type" class="form-select form-select-sm">
                        <option value="">{{ __('Tous les types') }}</option>
                        @foreach($documentTypes as $key => $label)
                            <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="confidentiality" class="form-select form-select-sm">
                        <option value="">{{ __('Confidentialité') }}</option>
                        @foreach($confidentialities as $confidentiality)
                            <option value="{{ $confidentiality->value }}" @selected(request('confidentiality') === $confidentiality->value)>{{ $confidentiality->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sm btn-secondary w-100" type="submit"><i class="ti ti-search"></i> {{ __('Rechercher') }}</button>
                </div>
                <div class="col-md-2">
                    <select name="tag" class="form-select form-select-sm">
                        <option value="">{{ __('Tag') }}</option>
                        @foreach($tags as $tag)
                            <option value="{{ $tag->id }}" @selected((int) request('tag') === (int) $tag->id)>{{ $tag->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="link" class="form-select form-select-sm">
                        <option value="">{{ __('Module lié') }}</option>
                        @foreach($linkableTypes as $key => $definition)
                            <option value="{{ $key }}" @selected(request('link') === $key)>{{ $definition['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm" title="{{ __('Du') }}">
                </div>
                <div class="col-md-2">
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm" title="{{ __('Au') }}">
                </div>
            </form>

            @include('dms::backend.documents.partials.table', ['documents' => $documents])
        </div>
    </div>
</section>
@endsection

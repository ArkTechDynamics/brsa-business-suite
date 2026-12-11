@extends('backend.layout.main')

@section('content')
@php
    $allowed = (array) config('dms.allowed_extensions', []);
    $maxKb = (int) config('dms.max_size_kb', 20480);
@endphp
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-upload"></i> {{ __('Nouveau document') }}</h4>
            <small class="text-muted">{{ __('Téléverser dans la GED, classer et associer à un dossier métier') }}</small>
        </div>
        <a href="{{ route('dms.documents.index') }}" class="btn btn-light">{{ __('Retour à l\'explorateur') }}</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('dms.documents.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Fichier et identification') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('Fichier') }} *</label>
                    <input type="file" name="file" required
                           accept="{{ collect($allowed)->map(fn ($ext) => '.' . $ext)->implode(',') }}"
                           class="form-control @error('file') is-invalid @enderror">
                    @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="text-muted">
                        {{ __('Extensions autorisées : :extensions', ['extensions' => implode(', ', $allowed)]) }}
                        · {{ __('Taille max : :size Mo', ['size' => number_format($maxKb / 1024, 0, ',', ' ')]) }}
                    </small>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Titre') }} *</label>
                    <input type="text" name="title" required maxlength="191" value="{{ old('title') }}"
                           class="form-control @error('title') is-invalid @enderror">
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Description') }}</label>
                    <textarea name="description" rows="3" maxlength="5000" class="form-control">{{ old('description') }}</textarea>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Classement et sécurité') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">{{ __('Dossier') }}</label>
                    <select name="folder_id" class="form-select">
                        <option value="">{{ __('— Racine GED —') }}</option>
                        @foreach($folderOptions as $option)
                            <option value="{{ $option['id'] }}" @selected((int) old('folder_id', $prefill['folder_id']) === (int) $option['id'])>
                                {{ $option['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Type de document') }}</label>
                    <select name="document_type" class="form-select">
                        <option value="">{{ __('— Non défini —') }}</option>
                        @foreach($documentTypes as $key => $label)
                            <option value="{{ $key }}" @selected(old('document_type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Confidentialité') }} *</label>
                    <select name="confidentiality" class="form-select" required>
                        @foreach($confidentialities as $confidentiality)
                            <option value="{{ $confidentiality->value }}" @selected(old('confidentiality', 'internal') === $confidentiality->value)>
                                {{ $confidentiality->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Date d\'expiration') }}</label>
                    <input type="date" name="expires_at" value="{{ old('expires_at') }}" class="form-control">
                    <small class="text-muted">{{ __('Assurance, visite technique, bail…') }}</small>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Conservation jusqu\'au') }}</label>
                    <input type="date" name="retention_until" value="{{ old('retention_until') }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Tags') }}</label>
                    <select name="tags[]" multiple size="4" class="form-select">
                        @foreach($tags as $tag)
                            <option value="{{ $tag->id }}" @selected(in_array($tag->id, (array) old('tags', [])))>{{ $tag->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Association métier (optionnelle)') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">{{ __('Module / type de cible') }}</label>
                    <select name="linkable_type" class="form-select">
                        <option value="">{{ __('— Aucune association —') }}</option>
                        @foreach($linkableTypes as $key => $definition)
                            <option value="{{ $key }}" @selected(old('linkable_type', $prefill['linkable_type']) === $key)>{{ $definition['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Identifiant de l\'enregistrement') }}</label>
                    <input type="number" min="1" name="linkable_id" value="{{ old('linkable_id', $prefill['linkable_id']) }}" class="form-control">
                    <small class="text-muted">{{ __('Ex. n° du dossier de transit ou du projet.') }}</small>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Rôle du document') }}</label>
                    <select name="link_role" class="form-select">
                        @foreach($linkRoles as $key => $label)
                            <option value="{{ $key }}" @selected(old('link_role', $prefill['link_role'] ?: 'attachment') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ __('Téléverser le document') }}</button>
        </div>
    </form>
</section>
@endsection

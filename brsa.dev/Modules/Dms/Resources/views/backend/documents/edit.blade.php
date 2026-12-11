@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-edit"></i> {{ __('Modifier le document') }}</h4>
            <small class="text-muted">{{ $document->title }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('dms.documents.show', $document) }}" class="btn btn-light">{{ __('Retour à la fiche') }}</a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('dms.documents.update', $document) }}">
        @csrf @method('PUT')

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Métadonnées') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('Titre') }} *</label>
                    <input type="text" name="title" required maxlength="191" value="{{ old('title', $document->title) }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Dossier') }}</label>
                    <select name="folder_id" class="form-select">
                        <option value="">{{ __('— Racine GED —') }}</option>
                        @foreach($folderOptions as $option)
                            <option value="{{ $option['id'] }}" @selected((int) old('folder_id', $document->folder_id) === (int) $option['id'])>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Type') }}</label>
                    <select name="document_type" class="form-select">
                        <option value="">{{ __('— Non défini —') }}</option>
                        @foreach($documentTypes as $key => $label)
                            <option value="{{ $key }}" @selected(old('document_type', $document->document_type) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Confidentialité') }} *</label>
                    <select name="confidentiality" class="form-select" required>
                        @foreach($confidentialities as $confidentiality)
                            <option value="{{ $confidentiality->value }}" @selected(old('confidentiality', $document->confidentiality) === $confidentiality->value)>{{ $confidentiality->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Expiration') }}</label>
                    <input type="date" name="expires_at" value="{{ old('expires_at', $document->expires_at?->format('Y-m-d')) }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Conservation jusqu\'au') }}</label>
                    <input type="date" name="retention_until" value="{{ old('retention_until', $document->retention_until?->format('Y-m-d')) }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Tags') }}</label>
                    <select name="tags[]" multiple size="4" class="form-select">
                        @foreach($tags as $tag)
                            <option value="{{ $tag->id }}" @selected(in_array($tag->id, (array) old('tags', $document->tags->pluck('id')->all())))>{{ $tag->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Description') }}</label>
                    <textarea name="description" rows="4" maxlength="5000" class="form-control">{{ old('description', $document->description) }}</textarea>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ __('Enregistrer') }}</button>
        </div>
    </form>
</section>
@endsection

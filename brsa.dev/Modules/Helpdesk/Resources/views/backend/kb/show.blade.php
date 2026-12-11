@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-1">{{ $article->title }}</h4>
            <div class="d-flex gap-2 flex-wrap align-items-center">
                <span class="badge bg-{{ $article->statusEnum()->color() }}">{{ $article->statusEnum()->label() }}</span>
                <span class="badge bg-{{ $article->visibilityEnum()->color() }}">{{ $article->visibilityEnum()->label() }}</span>
                <span class="badge bg-light text-dark">{{ $article->category?->name ?: __('Sans catégorie') }}</span>
                <small class="text-muted">
                    {{ $article->author?->name ?: '—' }} · {{ $article->created_at?->format('d/m/Y H:i') }} · {{ $article->views }} {{ __('vues') }}
                </small>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('helpdesk.kb.index') }}" class="btn btn-light">{{ __('Retour à la base') }}</a>
            @can('helpdesk-kb-manage')
            <button class="btn btn-outline-secondary" data-toggle="collapse" data-target="#kb-edit"><i class="ti ti-edit"></i> {{ __('Modifier') }}</button>
            @endcan
        </div>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @can('helpdesk-kb-manage')
    <div id="kb-edit" class="collapse mb-3">
        <div class="card">
            <div class="card-header"><strong>{{ __('Modifier l’article') }}</strong></div>
            <div class="card-body">
                <form method="POST" action="{{ route('helpdesk.kb.update', $article) }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Catégorie') }} *</label>
                            <select name="category_id" class="form-control" required>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((int) $article->category_id === (int) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">{{ __('Titre') }} *</label>
                            <input type="text" name="title" class="form-control" required maxlength="191" value="{{ $article->title }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Slug') }} *</label>
                            <input type="text" name="slug" class="form-control" required maxlength="191" value="{{ $article->slug }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Statut') }} *</label>
                            <select name="status" class="form-control" required>
                                @foreach($statuses as $key => $label)
                                    <option value="{{ $key }}" @selected($article->status === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Visibilité') }} *</label>
                            <select name="visibility" class="form-control" required>
                                @foreach($visibilities as $key => $label)
                                    <option value="{{ $key }}" @selected($article->visibility === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Résumé') }}</label>
                            <input type="text" name="excerpt" class="form-control" maxlength="500" value="{{ $article->excerpt }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Contenu') }} *</label>
                            <textarea name="content" rows="8" class="form-control" required>{{ $article->content }}</textarea>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <button class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ __('Enregistrer') }}</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('helpdesk.kb.destroy', $article) }}" class="mt-2" onsubmit="return confirm('{{ __('Supprimer cet article ?') }}')">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm"><i class="ti ti-trash"></i> {{ __('Supprimer') }}</button>
                </form>
            </div>
        </div>
    </div>
    @endcan

    <div class="card">
        <div class="card-body">
            @if($article->excerpt)
                <p class="lead text-muted">{{ $article->excerpt }}</p>
                <hr>
            @endif
            <div class="kb-content">{!! nl2br(e($article->content)) !!}</div>
        </div>
        <div class="card-footer text-muted small">
            {{ __('Publié le :date', ['date' => $article->published_at?->format('d/m/Y H:i') ?? '—']) }}
            · {{ __('Dernière mise à jour :date', ['date' => $article->updated_at?->format('d/m/Y H:i') ?? '—']) }}
        </div>
    </div>
</section>
@endsection

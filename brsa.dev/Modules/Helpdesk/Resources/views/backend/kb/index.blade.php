@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-book"></i> {{ __('Base de connaissances') }}</h4>
            <small class="text-muted">{{ __('Articles d’aide internes et portail client') }}</small>
        </div>
        @can('helpdesk-kb-manage')
        <button class="btn btn-info" data-toggle="collapse" data-target="#kb-create">
            <i class="ti ti-plus"></i> {{ __('Nouvel article') }}
        </button>
        @endcan
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @can('helpdesk-kb-manage')
    <div id="kb-create" class="collapse mb-3">
        <div class="card">
            <div class="card-header"><strong>{{ __('Créer un article') }}</strong></div>
            <div class="card-body">
                <form method="POST" action="{{ route('helpdesk.kb.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Catégorie') }} *</label>
                            <select name="category_id" class="form-control" required>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">{{ __('Titre') }} *</label>
                            <input type="text" name="title" class="form-control" required maxlength="191" value="{{ old('title') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Slug') }}</label>
                            <input type="text" name="slug" class="form-control" maxlength="191" value="{{ old('slug') }}" placeholder="{{ __('Généré depuis le titre') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Statut') }} *</label>
                            <select name="status" class="form-control" required>
                                @foreach($statuses as $key => $label)<option value="{{ $key }}" @selected($key === 'draft')>{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Visibilité') }} *</label>
                            <select name="visibility" class="form-control" required>
                                @foreach($visibilities as $key => $label)<option value="{{ $key }}" @selected($key === 'internal')>{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Résumé') }}</label>
                            <input type="text" name="excerpt" class="form-control" maxlength="500" value="{{ old('excerpt') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Contenu') }} *</label>
                            <textarea name="content" rows="6" class="form-control" required>{{ old('content') }}</textarea>
                        </div>
                    </div>
                    <button class="btn btn-info mt-3"><i class="ti ti-device-floppy"></i> {{ __('Créer l’article') }}</button>
                </form>
            </div>
        </div>
    </div>
    @endcan

    <div class="row g-3">
        <div class="col-lg-3">
            <div class="card mb-3">
                <div class="card-header"><strong>{{ __('Catégories') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-3">
                        @forelse($categories as $category)
                            <li class="d-flex justify-content-between align-items-center border-bottom py-1">
                                <span>{{ $category->name }} <small class="text-muted">({{ (int) $category->articles_count }})</small></span>
                                @can('helpdesk-kb-manage')
                                <a href="{{ route('helpdesk.kb.index', ['edit_category' => $category->id]) }}" class="small text-muted"><i class="ti ti-edit"></i></a>
                                @endcan
                            </li>
                        @empty
                            <li class="text-muted">{{ __('Aucune catégorie.') }}</li>
                        @endforelse
                    </ul>

                    @can('helpdesk-kb-manage')
                    <form method="POST" action="{{ $editingCategory ? route('helpdesk.kb.categories.update', $editingCategory) : route('helpdesk.kb.categories.store') }}">
                        @csrf
                        @if($editingCategory) @method('PUT') @endif
                        <input type="text" name="name" class="form-control form-control-sm mb-2" required maxlength="120"
                               value="{{ old('name', $editingCategory?->name) }}" placeholder="{{ __('Nom de la catégorie') }}">
                        <input type="text" name="slug" class="form-control form-control-sm mb-2" maxlength="120"
                               value="{{ old('slug', $editingCategory?->slug) }}" placeholder="{{ __('Slug (optionnel)') }}">
                        <div class="form-check mb-2">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input" id="kb-category-active"
                                   @checked((bool) old('is_active', $editingCategory?->is_active ?? true))>
                            <label class="form-check-label" for="kb-category-active">{{ __('Active') }}</label>
                        </div>
                        <button class="btn btn-sm btn-outline-info w-100">
                            {{ $editingCategory ? __('Mettre à jour') : __('Ajouter la catégorie') }}
                        </button>
                        @if($editingCategory)
                            <a href="{{ route('helpdesk.kb.index') }}" class="btn btn-sm btn-light w-100 mt-1">{{ __('Annuler') }}</a>
                        @endif
                    </form>
                    @endcan
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-2 mb-3">
                        <div class="col-md-5">
                            <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Titre, résumé, contenu…') }}">
                        </div>
                        <div class="col-md-3">
                            <select name="category_id" class="form-control">
                                <option value="">{{ __('Toutes catégories') }}</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="status" class="form-control">
                                <option value="">{{ __('Statuts') }}</option>
                                @foreach($statuses as $key => $label)
                                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-secondary w-100"><i class="ti ti-search"></i></button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Titre') }}</th>
                                    <th>{{ __('Catégorie') }}</th>
                                    <th>{{ __('Statut') }}</th>
                                    <th>{{ __('Visibilité') }}</th>
                                    <th>{{ __('Vues') }}</th>
                                    <th>{{ __('Auteur') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($articles as $article)
                                <tr>
                                    <td style="max-width:320px">
                                        <a href="{{ route('helpdesk.kb.show', $article) }}" class="fw-semibold">{{ $article->title }}</a>
                                        <div class="text-muted small text-truncate">{{ $article->excerpt }}</div>
                                    </td>
                                    <td>{{ $article->category?->name ?: '—' }}</td>
                                    <td><span class="badge bg-{{ $article->statusEnum()->color() }}">{{ $article->statusEnum()->label() }}</span></td>
                                    <td><span class="badge bg-{{ $article->visibilityEnum()->color() }}">{{ $article->visibilityEnum()->label() }}</span></td>
                                    <td>{{ (int) $article->views }}</td>
                                    <td>{{ $article->author?->name ?: '—' }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('helpdesk.kb.show', $article) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-eye"></i></a>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Aucun article.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $articles->links() }}
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

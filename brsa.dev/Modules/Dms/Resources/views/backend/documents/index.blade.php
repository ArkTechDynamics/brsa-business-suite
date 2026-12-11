@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-folder"></i> {{ __('Gestion électronique des documents') }}</h4>
            <small class="text-muted">{{ __('Dossiers, versions, partages et liens vers les modules métier') }}</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('dms-documents-upload')
                <a href="{{ route('dms.documents.create') }}" class="btn btn-info">
                    <i class="ti ti-upload"></i> {{ __('Nouveau document') }}
                </a>
            @endcan
            @can('dms-tags-manage')
                <a href="{{ route('dms.tags.index') }}" class="btn btn-outline-secondary">
                    <i class="ti ti-tags"></i> {{ __('Tags') }}
                </a>
            @endcan
            @can('dms-audit-view')
                <a href="{{ route('dms.activity.index') }}" class="btn btn-outline-secondary">
                    <i class="ti ti-history"></i> {{ __('Journal') }}
                </a>
            @endcan
            @can('dms-settings-manage')
                <a href="{{ route('dms.settings.index') }}" class="btn btn-outline-secondary">
                    <i class="ti ti-settings"></i>
                </a>
            @endcan
        </div>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Documents visibles') }}</div>
                    <div class="h4 mb-0">{{ number_format($stats['total'], 0, ',', ' ') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Volume stocké') }}</div>
                    <div class="h4 mb-0">{{ number_format($stats['storage'] / 1048576, 2, ',', ' ') }} Mo</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Documents expirés') }}</div>
                    <div class="h4 mb-0 {{ $stats['expired'] > 0 ? 'text-warning' : '' }}">{{ number_format($stats['expired'], 0, ',', ' ') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Sans association métier') }}</div>
                    <div class="h4 mb-0">{{ number_format($stats['unlinked'], 0, ',', ' ') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-3">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong><i class="ti ti-folders"></i> {{ __('Dossiers') }}</strong>
                    <a href="{{ route('dms.documents.index') }}" class="btn btn-sm btn-light">{{ __('Tout') }}</a>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        @forelse($folderTree as $folder)
                            @include('dms::backend.folders.tree-item', ['folder' => $folder, 'selectedFolder' => $selectedFolder])
                        @empty
                            <li class="text-muted small">{{ __('Aucun dossier.') }}</li>
                        @endforelse
                    </ul>

                    @can('dms-folders-manage')
                        <hr>
                        <form action="{{ route('dms.folders.store') }}" method="POST" class="row g-2">
                            @csrf
                            <input type="hidden" name="parent_id" value="{{ $selectedFolder?->id }}">
                            <div class="col-12">
                                <input type="text" name="name" required maxlength="120" class="form-control form-control-sm"
                                       placeholder="{{ $selectedFolder ? __('Nouveau sous-dossier de :name', ['name' => $selectedFolder->name]) : __('Nouveau dossier racine') }}">
                            </div>
                            <div class="col-12">
                                <button class="btn btn-sm btn-outline-primary w-100">
                                    <i class="ti ti-plus"></i> {{ __('Créer le dossier') }}
                                </button>
                            </div>
                        </form>
                    @endcan
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            @if($selectedFolder)
                <div class="card mb-3">
                    <div class="card-body py-2">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <i class="ti ti-folder-filled"></i>
                                <strong>{{ $selectedFolder->name }}</strong>
                                <div class="text-muted small">{{ $selectedFolder->path }}</div>
                            </div>
                            @can('dms-folders-manage')
                                <form action="{{ route('dms.folders.destroy', $selectedFolder) }}" method="POST"
                                      onsubmit="return confirm('{{ __('Supprimer ce dossier ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                                </form>
                            @endcan
                        </div>

                        @can('dms-folders-manage')
                            <hr class="my-2">
                            <form action="{{ route('dms.folders.update', $selectedFolder) }}" method="POST" class="row g-2">
                                @csrf @method('PUT')
                                <input type="hidden" name="parent_id" value="{{ $selectedFolder->parent_id }}">
                                <div class="col-md-4">
                                    <input type="text" name="name" value="{{ $selectedFolder->name }}" required maxlength="120" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-4">
                                    <input type="text" name="description" value="{{ $selectedFolder->description }}" maxlength="255" class="form-control form-control-sm" placeholder="{{ __('Description') }}">
                                </div>
                                <div class="col-md-2">
                                    <select name="module_context" class="form-select form-select-sm">
                                        <option value="">{{ __('Contexte') }}</option>
                                        @foreach(config('dms.folder_contexts', []) as $key => $label)
                                            <option value="{{ $key }}" @selected($selectedFolder->module_context === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-sm btn-info w-100">{{ __('Enregistrer') }}</button>
                                </div>
                            </form>
                        @endcan
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('dms.documents.index') }}" class="row g-2 mb-3">
                        @if($selectedFolder)
                            <input type="hidden" name="folder" value="{{ $selectedFolder->id }}">
                        @endif
                        <div class="col-md-4">
                            <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm"
                                   placeholder="{{ __('Titre, description, nom de fichier…') }}">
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
                                <option value="">{{ __('Tous (hors archives)') }}</option>
                                @foreach($statuses as $status)
                                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-sm btn-secondary w-100" type="submit">
                                <i class="ti ti-search"></i> {{ __('Rechercher') }}
                            </button>
                        </div>
                        <div class="col-md-3">
                            <select name="tag" class="form-select form-select-sm">
                                <option value="">{{ __('Tous les tags') }}</option>
                                @foreach($tags as $tag)
                                    <option value="{{ $tag->id }}" @selected((int) request('tag') === (int) $tag->id)>{{ $tag->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="link" class="form-select form-select-sm">
                                <option value="">{{ __('Tous les modules liés') }}</option>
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
                        <div class="col-md-2">
                            <a href="{{ route('dms.documents.index', $selectedFolder ? ['folder' => $selectedFolder->id] : []) }}" class="btn btn-sm btn-light w-100">
                                {{ __('Réinitialiser') }}
                            </a>
                        </div>
                    </form>

                    @include('dms::backend.documents.partials.table', ['documents' => $documents])
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

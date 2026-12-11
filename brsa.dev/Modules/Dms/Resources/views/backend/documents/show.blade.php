@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-1">
                <i class="ti ti-file"></i> {{ $document->title }}
                <span class="badge bg-{{ $document->confidentialityEnum()->color() }}">{{ $document->confidentialityEnum()->label() }}</span>
                <span class="badge bg-{{ $document->statusEnum()->color() }}">{{ $document->statusEnum()->label() }}</span>
                @if($document->isExpired())
                    <span class="badge bg-warning">{{ __('Expiré') }}</span>
                @endif
            </h4>
            <div class="text-muted small">
                {{ $document->typeLabel() }} · v{{ (int) $document->version }} · {{ $document->humanSize() }}
                · {{ $document->original_name }}
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('dms.documents.preview', $document) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                <i class="ti ti-eye"></i> {{ __('Aperçu') }}
            </a>
            @if($can['download'])
                <a href="{{ route('dms.documents.download', $document) }}" class="btn btn-outline-primary">
                    <i class="ti ti-download"></i> {{ __('Télécharger') }}
                </a>
            @endif
            @if($can['edit'])
                <a href="{{ route('dms.documents.edit', $document) }}" class="btn btn-outline-secondary">
                    <i class="ti ti-edit"></i> {{ __('Modifier') }}
                </a>
            @endif
            @if($can['archive'])
                @if($document->isArchived())
                    <form action="{{ route('dms.documents.restore', $document) }}" method="POST">
                        @csrf
                        <button class="btn btn-outline-warning"><i class="ti ti-restore"></i> {{ __('Restaurer') }}</button>
                    </form>
                @else
                    <form action="{{ route('dms.documents.archive', $document) }}" method="POST">
                        @csrf
                        <button class="btn btn-outline-warning"><i class="ti ti-archive"></i> {{ __('Archiver') }}</button>
                    </form>
                @endif
            @endif
            @if($can['delete'])
                <form action="{{ route('dms.documents.destroy', $document) }}" method="POST"
                      onsubmit="return confirm('{{ __('Supprimer ce document ? Il part en corbeille pour 30 jours.') }}')">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger"><i class="ti ti-trash"></i></button>
                </form>
            @endif
            <a href="{{ route('dms.documents.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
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

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><strong>{{ __('Informations du document') }}</strong></div>
                <div class="card-body row g-3 small">
                    <div class="col-md-4">
                        <span class="text-muted">{{ __('Dossier') }}</span>
                        <div class="fw-semibold">
                            @if($document->folder)
                                <a href="{{ route('dms.documents.index', ['folder' => $document->folder_id]) }}">{{ $document->folder->breadcrumbLabel() }}</a>
                            @else
                                {{ __('Racine GED') }}
                            @endif
                        </div>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted">{{ __('Type') }}</span>
                        <div class="fw-semibold">{{ $document->typeLabel() }}</div>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted">{{ __('Téléversé par') }}</span>
                        <div class="fw-semibold">{{ $document->uploader?->name ?: '—' }}</div>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted">{{ __('Expiration') }}</span>
                        <div class="fw-semibold {{ $document->expires_at?->isPast() ? 'text-danger' : '' }}">
                            {{ $document->expires_at?->format('d/m/Y') ?: '—' }}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted">{{ __('Conservation jusqu\'au') }}</span>
                        <div class="fw-semibold">{{ $document->retention_until?->format('d/m/Y') ?: '—' }}</div>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted">{{ __('Créé le') }}</span>
                        <div class="fw-semibold">{{ $document->created_at?->format('d/m/Y H:i') }}</div>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted">{{ __('Type MIME') }}</span>
                        <div class="fw-semibold">{{ $document->mime_type }}</div>
                    </div>
                    <div class="col-md-8">
                        <span class="text-muted">{{ __('SHA-256') }}</span>
                        <div class="fw-semibold font-monospace text-break small">{{ $document->sha256 }}</div>
                    </div>
                    <div class="col-12">
                        <span class="text-muted">{{ __('Tags') }}</span>
                        <div class="mt-1">
                            @forelse($document->tags as $tag)
                                <span class="badge bg-light text-dark">{{ $tag->name }}</span>
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                        </div>
                    </div>
                    @if($document->description)
                        <div class="col-12">
                            <span class="text-muted">{{ __('Description') }}</span>
                            <div>{{ $document->description }}</div>
                        </div>
                    @endif
                    @if(!empty($document->metadata))
                        <div class="col-12">
                            <span class="text-muted">{{ __('Métadonnées') }}</span>
                            <div class="d-flex flex-wrap gap-2 mt-1">
                                @foreach($document->metadata as $key => $value)
                                    <span class="badge bg-light text-dark">{{ $key }} : {{ is_scalar($value) ? $value : json_encode($value) }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong><i class="ti ti-scan"></i> {{ __('Texte OCR') }}</strong>
                    <span class="badge bg-{{ $document->ocrStatusColor() }}">{{ $document->ocrStatusLabel() }}</span>
                </div>
                <div class="card-body">
                    @if($document->hasOcrText())
                        <pre class="mb-0 small text-wrap" style="max-height: 240px; overflow: auto; white-space: pre-wrap;">{{ $document->ocr_text }}</pre>
                    @else
                        <span class="text-muted">
                            {{ __('Aucun texte extrait. Relancez avec la commande dms:ocr si un moteur OCR est disponible.') }}
                            <code>php artisan dms:ocr {{ $document->id }}</code>
                        </span>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Versions') }}</strong>
                    <a href="{{ route('dms.documents.versions.index', $document) }}" class="btn btn-sm btn-light">{{ __('Toutes les versions') }}</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Version') }}</th>
                                    <th>{{ __('Fichier') }}</th>
                                    <th>{{ __('Taille') }}</th>
                                    <th>{{ __('Note') }}</th>
                                    <th>{{ __('Par') }}</th>
                                    <th>{{ __('Date') }}</th>
                                    <th class="text-end"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($document->versions as $version)
                                    <tr>
                                        <td>
                                            v{{ $version->version }}
                                            @if((int) $version->version === (int) $document->version)
                                                <span class="badge bg-success">{{ __('Courante') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-truncate" style="max-width: 200px">{{ $version->original_name }}</td>
                                        <td>{{ $version->humanSize() }}</td>
                                        <td>{{ $version->change_note ?: '—' }}</td>
                                        <td>{{ $version->uploader?->name ?: '—' }}</td>
                                        <td>{{ $version->created_at?->format('d/m/Y H:i') }}</td>
                                        <td class="text-end">
                                            @if($can['download'])
                                                <a href="{{ route('dms.documents.versions.download', [$document, $version]) }}" class="btn btn-sm btn-outline-secondary">
                                                    <i class="ti ti-download"></i>
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($can['edit'])
                        <hr>
                        <form action="{{ route('dms.documents.versions.store', $document) }}" method="POST" enctype="multipart/form-data" class="row g-2">
                            @csrf
                            <div class="col-md-5">
                                <input type="file" name="file" required class="form-control form-control-sm">
                            </div>
                            <div class="col-md-5">
                                <input type="text" name="change_note" maxlength="255" class="form-control form-control-sm" placeholder="{{ __('Note de version (optionnelle)') }}">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-info w-100"><i class="ti ti-upload"></i> {{ __('Ajouter') }}</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><strong>{{ __('Partages et ACL') }}</strong></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Bénéficiaire') }}</th>
                                    <th>{{ __('Voir') }}</th>
                                    <th>{{ __('Télécharger') }}</th>
                                    <th>{{ __('Téléverser') }}</th>
                                    <th>{{ __('Expire le') }}</th>
                                    <th>{{ __('Lien temporaire') }}</th>
                                    <th class="text-end"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($document->shares as $share)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $share->targetLabel() }}</div>
                                            <small class="text-muted">{{ \Modules\Dms\Support\MorphTypes::shareableLabel($share->shareable_type) }} #{{ $share->shareable_id }}</small>
                                        </td>
                                        <td><i class="ti ti-{{ $share->can_view ? 'check text-success' : 'x text-danger' }}"></i></td>
                                        <td><i class="ti ti-{{ $share->can_download ? 'check text-success' : 'x text-danger' }}"></i></td>
                                        <td><i class="ti ti-{{ $share->can_upload ? 'check text-success' : 'x text-danger' }}"></i></td>
                                        <td>
                                            @if($share->expires_at)
                                                <span class="{{ $share->isExpired() ? 'text-danger' : '' }}">{{ $share->expires_at->format('d/m/Y H:i') }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($share->access_token)
                                                <span class="badge bg-info">{{ __('Actif') }}</span>
                                                <small class="text-muted d-block">{{ $share->token_expires_at?->format('d/m/Y H:i') }}</small>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if($can['share'])
                                                <form action="{{ route('dms.documents.shares.destroy', [$document, $share]) }}" method="POST"
                                                      onsubmit="return confirm('{{ __('Révoquer ce partage ?') }}')">
                                                    @csrf @method('DELETE')
                                                    <button class="btn btn-sm btn-outline-danger"><i class="ti ti-x"></i></button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted">{{ __('Aucun partage.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($can['share'])
                        <hr>
                        <form action="{{ route('dms.documents.shares.store', $document) }}" method="POST" class="row g-2">
                            @csrf
                            <div class="col-md-3">
                                <select name="shareable_type" class="form-select form-select-sm" required>
                                    @foreach($shareableTypes as $key => $definition)
                                        <option value="{{ $key }}">{{ $definition['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="number" name="shareable_id" min="1" required class="form-control form-control-sm" placeholder="{{ __('ID cible') }}">
                            </div>
                            <div class="col-md-2">
                                <input type="datetime-local" name="expires_at" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-check-inline">
                                    <input type="hidden" name="can_view" value="0">
                                    <input class="form-check-input" type="checkbox" name="can_view" value="1" id="share-view" checked>
                                    <label class="form-check-label" for="share-view">{{ __('Voir') }}</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input type="hidden" name="can_download" value="0">
                                    <input class="form-check-input" type="checkbox" name="can_download" value="1" id="share-download" checked>
                                    <label class="form-check-label" for="share-download">{{ __('Télécharger') }}</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input type="hidden" name="can_upload" value="0">
                                    <input class="form-check-input" type="checkbox" name="can_upload" value="1" id="share-upload">
                                    <label class="form-check-label" for="share-upload">{{ __('Téléverser') }}</label>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="generate_token" value="1" id="share-token">
                                    <label class="form-check-label" for="share-token">{{ __('Lien temporaire') }}</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-sm btn-info"><i class="ti ti-share"></i> {{ __('Partager') }}</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><strong>{{ __('Associations métier') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        @forelse($document->links as $link)
                            <li class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                                <div class="text-truncate">
                                    <span class="badge bg-light text-dark">{{ $link->roleLabel() }}</span>
                                    <span class="fw-semibold">{{ $link->targetLabel() }}</span>
                                    <small class="text-muted d-block">
                                        {{ \Modules\Dms\Support\MorphTypes::linkableLabel($link->linkable_type) }} #{{ $link->linkable_id }}
                                    </small>
                                </div>
                                @if($can['edit'])
                                    <form action="{{ route('dms.documents.links.destroy', [$document, $link]) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="ti ti-unlink"></i></button>
                                    </form>
                                @endif
                            </li>
                        @empty
                            <li class="text-muted text-center py-2">{{ __('Aucune association métier.') }}</li>
                        @endforelse
                    </ul>

                    @if($can['edit'])
                        <hr>
                        <form action="{{ route('dms.documents.links.store', $document) }}" method="POST" class="row g-2">
                            @csrf
                            <div class="col-md-4">
                                <select name="linkable_type" class="form-select form-select-sm" required>
                                    @foreach($linkableTypes as $key => $definition)
                                        <option value="{{ $key }}">{{ $definition['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="number" name="linkable_id" min="1" required class="form-control form-control-sm" placeholder="{{ __('ID cible') }}">
                            </div>
                            <div class="col-md-3">
                                <select name="link_role" class="form-select form-select-sm">
                                    @foreach($linkRoles as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-info w-100"><i class="ti ti-link"></i></button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><strong>{{ __('Journal d\'activité') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        @forelse($activities as $activity)
                            <li class="border-bottom py-2">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="badge bg-{{ $activity->actionColor() }}">{{ $activity->actionLabel() }}</span>
                                    <small class="text-muted">{{ $activity->created_at?->format('d/m/Y H:i') }}</small>
                                </div>
                                <div class="small mt-1">
                                    {{ $activity->actor?->name ?: __('Système') }}
                                    @if($activity->ip_address)
                                        <span class="text-muted">· {{ $activity->ip_address }}</span>
                                    @endif
                                </div>
                                @if(!empty($activity->metadata))
                                    <div class="text-muted small text-truncate">
                                        @foreach($activity->metadata as $metaKey => $metaValue)
                                            <span>{{ $metaKey }} : {{ is_scalar($metaValue) ? $metaValue : json_encode($metaValue) }}</span>@if(!$loop->last) · @endif
                                        @endforeach
                                    </div>
                                @endif
                            </li>
                        @empty
                            <li class="text-muted text-center py-2">{{ __('Aucune activité.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

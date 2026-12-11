@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-settings"></i> {{ __('Paramètres de la GED') }}</h4>
            <small class="text-muted">{{ __('Configuration active du module Dms (lecture seule dans cette version)') }}</small>
        </div>
        <a href="{{ route('dms.documents.index') }}" class="btn btn-light">{{ __('Explorateur') }}</a>
    </div>

    <div class="row g-3 mb-3">
        @foreach([
            'documents' => __('Documents'),
            'versions' => __('Versions'),
            'links' => __('Associations'),
            'shares' => __('Partages'),
            'tags' => __('Tags'),
            'activities' => __('Activités'),
            'trashed' => __('Corbeille'),
        ] as $key => $label)
            <div class="col-md-3 col-6">
                <div class="card h-100">
                    <div class="card-body py-3">
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="h5 mb-0">{{ number_format((int) ($stats[$key] ?? 0), 0, ',', ' ') }}</div>
                    </div>
                </div>
            </div>
        @endforeach
        <div class="col-md-3 col-6">
            <div class="card h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">{{ __('Volume stocké') }}</div>
                    <div class="h5 mb-0">{{ number_format($stats['storage'] / 1048576, 2, ',', ' ') }} Mo</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Stockage et limites') }}</strong></div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between border-bottom py-1"><span class="text-muted">{{ __('Disque') }}</span><span class="fw-semibold">{{ $storageDisk }}</span></div>
                    <div class="d-flex justify-content-between border-bottom py-1"><span class="text-muted">{{ __('Répertoire') }}</span><span class="fw-semibold">public/documents/{{ $storageRoot }}/{dossier}</span></div>
                    <div class="d-flex justify-content-between border-bottom py-1"><span class="text-muted">{{ __('Taille maximale') }}</span><span class="fw-semibold">{{ number_format($maxSizeKb / 1024, 0, ',', ' ') }} Mo</span></div>
                    <div class="border-bottom py-1">
                        <div class="text-muted mb-1">{{ __('Extensions autorisées') }}</div>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach($allowedExtensions as $extension)
                                <span class="badge bg-light text-dark">{{ $extension }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="py-1">
                        <div class="text-muted">{{ __('Règles de sécurité') }}</div>
                        <div>{{ __('Hash SHA-256 vérifié au téléchargement, aucun accès direct aux fichiers, suppression logique puis purge après 30 jours.') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Types de documents') }}</strong></div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($documentTypes as $key => $label)
                            <span class="badge bg-light text-dark">{{ $label }} <span class="text-muted">({{ $key }})</span></span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Cibles polymorphes autorisées') }}</strong></div>
                <div class="card-body small">
                    <div class="mb-2 fw-semibold">{{ __('Documents liables') }}</div>
                    <ul class="mb-3">
                        @foreach($linkableTypes as $key => $definition)
                            <li>{{ $definition['label'] }} <span class="text-muted">({{ $definition['class'] }})</span></li>
                        @endforeach
                    </ul>
                    <div class="mb-2 fw-semibold">{{ __('Partages possibles') }}</div>
                    <ul class="mb-0">
                        @foreach($shareableTypes as $key => $definition)
                            <li>{{ $definition['label'] }} <span class="text-muted">({{ $definition['class'] }})</span></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Rôles des documents liés') }}</strong></div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($linkRoles as $key => $label)
                            <span class="badge bg-light text-dark">{{ $label }} <span class="text-muted">({{ $key }})</span></span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header"><strong>{{ __('Permissions du module') }}</strong></div>
                <div class="card-body">
                    <div class="row g-2">
                        @foreach($permissions as $permission => $label)
                            <div class="col-md-4 small">
                                <span class="fw-semibold font-monospace">{{ $permission }}</span>
                                <div class="text-muted">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                    <div class="alert alert-info mb-0 mt-3">
                        {{ __('L\'activation du module (ModuleRegistry, modules_statuses.json, abonnement) est gérée par l\'administrateur de la plateforme.') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

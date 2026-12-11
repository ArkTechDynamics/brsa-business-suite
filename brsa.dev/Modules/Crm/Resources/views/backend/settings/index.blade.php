@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-settings"></i> {{ __('Paramètres CRM') }}</h4>
            <small class="text-muted">{{ __('Pipelines, étapes, sources et motifs de perte') }}</small>
        </div>
        <a href="{{ route('crm.dashboard') }}" class="btn btn-light">{{ __('Retour au CRM') }}</a>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Pipelines et étapes') }}</strong></div>
        <div class="card-body">
            @forelse($pipelines as $pipeline)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div>
                            <span class="fw-semibold">{{ $pipeline->name }}</span>
                            @if($pipeline->is_default)<span class="badge bg-info">{{ __('Par défaut') }}</span>@endif
                            @if(!$pipeline->is_active)<span class="badge bg-secondary">{{ __('Inactif') }}</span>@endif
                        </div>
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-toggle="collapse" data-target="#pipeline-edit-{{ $pipeline->id }}">
                            <i class="ti ti-edit"></i> {{ __('Modifier') }}
                        </button>
                    </div>

                    <div class="collapse mb-3" id="pipeline-edit-{{ $pipeline->id }}">
                        <form action="{{ route('crm.settings.pipelines.update', $pipeline) }}" method="POST" class="row g-2">
                            @csrf @method('PUT')
                            <div class="col-md-4"><input type="text" name="name" required class="form-control form-control-sm" value="{{ $pipeline->name }}"></div>
                            <div class="col-md-2"><input type="number" min="0" name="sort_order" class="form-control form-control-sm" value="{{ $pipeline->sort_order }}"></div>
                            <div class="col-md-2">
                                <input type="hidden" name="is_default" value="0">
                                <div class="form-check mt-1">
                                    <input type="checkbox" name="is_default" value="1" id="pipeline-default-{{ $pipeline->id }}" class="form-check-input" @checked($pipeline->is_default)>
                                    <label class="form-check-label small" for="pipeline-default-{{ $pipeline->id }}">{{ __('Défaut') }}</label>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <input type="hidden" name="is_active" value="0">
                                <div class="form-check mt-1">
                                    <input type="checkbox" name="is_active" value="1" id="pipeline-active-{{ $pipeline->id }}" class="form-check-input" @checked($pipeline->is_active)>
                                    <label class="form-check-label small" for="pipeline-active-{{ $pipeline->id }}">{{ __('Actif') }}</label>
                                </div>
                            </div>
                            <div class="col-md-2"><button class="btn btn-sm btn-info w-100">{{ __('Enregistrer') }}</button></div>
                        </form>
                    </div>

                    @foreach($pipeline->stages as $stage)
                        <div class="border rounded p-2 mb-2 bg-light">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <span class="fw-semibold" style="border-left: 4px solid {{ $stage->color ?: '#0d6efd' }}; padding-left: 6px;">{{ $stage->name }}</span>
                                    <span class="badge bg-secondary">{{ $stage->probability }} %</span>
                                    <span class="badge bg-light text-dark">{{ $stageTypes[$stage->type] ?? $stage->type }}</span>
                                    @if(!$stage->is_active)<span class="badge bg-secondary">{{ __('Inactive') }}</span>@endif
                                    @if($stage->rotting_days)<span class="badge bg-warning text-dark">{{ __('Rotation') }} {{ $stage->rotting_days }} j</span>@endif
                                </div>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-toggle="collapse" data-target="#stage-edit-{{ $stage->id }}"><i class="ti ti-edit"></i></button>
                                    <form action="{{ route('crm.settings.stages.destroy', $stage) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer cette étape ?') }}')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                            <div class="collapse mt-2" id="stage-edit-{{ $stage->id }}">
                                <form action="{{ route('crm.settings.stages.update', $stage) }}" method="POST" class="row g-2">
                                    @csrf @method('PUT')
                                    <div class="col-md-3"><input type="text" name="name" required class="form-control form-control-sm" value="{{ $stage->name }}"></div>
                                    <div class="col-md-1"><input type="number" min="0" max="100" name="probability" class="form-control form-control-sm" value="{{ $stage->probability }}"></div>
                                    <div class="col-md-2">
                                        <select name="type" class="form-control form-control-sm">
                                            @foreach($stageTypes as $key => $label)
                                                <option value="{{ $key }}" @selected($stage->type === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-1"><input type="color" name="color" class="form-control form-control-sm" value="{{ $stage->color ?: '#0d6efd' }}"></div>
                                    <div class="col-md-1"><input type="number" min="0" name="sort_order" class="form-control form-control-sm" value="{{ $stage->sort_order }}" title="{{ __('Ordre') }}"></div>
                                    <div class="col-md-1"><input type="number" min="0" max="365" name="rotting_days" class="form-control form-control-sm" value="{{ $stage->rotting_days }}" title="{{ __('Jours de rotation') }}"></div>
                                    <div class="col-md-1">
                                        <input type="hidden" name="is_active" value="0">
                                        <div class="form-check mt-1">
                                            <input type="checkbox" name="is_active" value="1" id="stage-active-{{ $stage->id }}" class="form-check-input" @checked($stage->is_active)>
                                            <label class="form-check-label small" for="stage-active-{{ $stage->id }}">{{ __('Active') }}</label>
                                        </div>
                                    </div>
                                    <div class="col-md-2"><button class="btn btn-sm btn-info w-100">{{ __('Enregistrer') }}</button></div>
                                </form>
                            </div>
                        </div>
                    @endforeach

                    <form action="{{ route('crm.settings.stages.store') }}" method="POST" class="row g-2 mt-2">
                        @csrf
                        <input type="hidden" name="pipeline_id" value="{{ $pipeline->id }}">
                        <div class="col-md-3"><input type="text" name="name" required class="form-control form-control-sm" placeholder="{{ __('Nouvelle étape') }}"></div>
                        <div class="col-md-1"><input type="number" min="0" max="100" name="probability" class="form-control form-control-sm" placeholder="%" value="0"></div>
                        <div class="col-md-2">
                            <select name="type" class="form-control form-control-sm">
                                @foreach($stageTypes as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-1"><input type="color" name="color" class="form-control form-control-sm" value="#0d6efd"></div>
                        <div class="col-md-1"><input type="number" min="0" name="sort_order" class="form-control form-control-sm" placeholder="{{ __('Ordre') }}"></div>
                        <div class="col-md-1"><input type="number" min="0" max="365" name="rotting_days" class="form-control form-control-sm" placeholder="{{ __('Jours') }}"></div>
                        <div class="col-md-3"><button class="btn btn-sm btn-outline-info w-100"><i class="ti ti-plus"></i> {{ __('Ajouter l\'étape') }}</button></div>
                    </form>
                </div>
            @empty
                <p class="text-muted">{{ __('Aucun pipeline. Créez-en un ci-dessous.') }}</p>
            @endforelse

            <hr>
            <h6 class="mb-2">{{ __('Nouveau pipeline') }}</h6>
            <form action="{{ route('crm.settings.pipelines.store') }}" method="POST" class="row g-2">
                @csrf
                <div class="col-md-4"><input type="text" name="name" required class="form-control form-control-sm" placeholder="{{ __('Nom du pipeline') }}"></div>
                <div class="col-md-2"><input type="number" min="0" name="sort_order" class="form-control form-control-sm" placeholder="{{ __('Ordre') }}"></div>
                <div class="col-md-2">
                    <div class="form-check mt-1">
                        <input type="checkbox" name="is_default" value="1" id="new-pipeline-default" class="form-check-input">
                        <label class="form-check-label small" for="new-pipeline-default">{{ __('Par défaut') }}</label>
                    </div>
                </div>
                <div class="col-md-2">
                    <input type="hidden" name="is_active" value="0">
                    <div class="form-check mt-1">
                        <input type="checkbox" name="is_active" value="1" id="new-pipeline-active" class="form-check-input" checked>
                        <label class="form-check-label small" for="new-pipeline-active">{{ __('Actif') }}</label>
                    </div>
                </div>
                <div class="col-md-2"><button class="btn btn-sm btn-info w-100">{{ __('Créer') }}</button></div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Sources des prospects') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled">
                        @foreach($sources as $source)
                            <li class="mb-2">
                                <form action="{{ route('crm.settings.sources.update', $source) }}" method="POST" class="d-flex gap-1">
                                    @csrf @method('PUT')
                                    <input type="text" name="name" required class="form-control form-control-sm" value="{{ $source->name }}">
                                    <select name="is_active" class="form-control form-control-sm" style="width: 110px">
                                        <option value="1" @selected($source->is_active)>{{ __('Active') }}</option>
                                        <option value="0" @selected(!$source->is_active)>{{ __('Inactive') }}</option>
                                    </select>
                                    <button class="btn btn-sm btn-outline-info"><i class="ti ti-device-floppy"></i></button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                    <form action="{{ route('crm.settings.sources.store') }}" method="POST" class="d-flex gap-1">
                        @csrf
                        <input type="text" name="name" required class="form-control form-control-sm" placeholder="{{ __('Nouvelle source') }}">
                        <button class="btn btn-sm btn-info"><i class="ti ti-plus"></i></button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Motifs de perte') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled">
                        @foreach($lostReasons as $lostReason)
                            <li class="mb-2">
                                <form action="{{ route('crm.settings.lost_reasons.update', $lostReason) }}" method="POST" class="d-flex gap-1">
                                    @csrf @method('PUT')
                                    <input type="text" name="name" required class="form-control form-control-sm" value="{{ $lostReason->name }}">
                                    <select name="is_active" class="form-control form-control-sm" style="width: 110px">
                                        <option value="1" @selected($lostReason->is_active)>{{ __('Active') }}</option>
                                        <option value="0" @selected(!$lostReason->is_active)>{{ __('Inactive') }}</option>
                                    </select>
                                    <button class="btn btn-sm btn-outline-info"><i class="ti ti-device-floppy"></i></button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                    <form action="{{ route('crm.settings.lost_reasons.store') }}" method="POST" class="d-flex gap-1">
                        @csrf
                        <input type="text" name="name" required class="form-control form-control-sm" placeholder="{{ __('Nouveau motif') }}">
                        <button class="btn btn-sm btn-info"><i class="ti ti-plus"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

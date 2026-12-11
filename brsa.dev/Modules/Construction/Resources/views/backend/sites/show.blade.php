@extends('backend.layout.main')

@section('content')
@php $tab = request('tab', 'summary'); @endphp
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-building"></i> {{ $site->code }} · {{ $site->name }}</h4>
            <div class="text-muted">
                {{ $site->customer?->company_name ?: $site->customer?->name ?: __('Sans client') }}
                · {{ $siteTypes[$site->site_type] ?? $site->site_type }}
                · <span class="badge bg-{{ $site->status?->color() ?? 'secondary' }}">{{ $site->statusLabel() }}</span>
                @if($site->project)
                    · <span class="small">{{ __('Projet') }} : {{ $site->project->title }}</span>
                @endif
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @can('construction-statement-create')
            <a href="{{ route('construction.statements.create', $site) }}" class="btn btn-info"><i class="ti ti-receipt"></i> {{ __('Nouvelle situation') }}</a>
            @endcan
            @can('construction-site-edit')
            <a href="{{ route('construction.sites.edit', $site) }}" class="btn btn-outline-secondary"><i class="ti ti-edit"></i> {{ __('Modifier') }}</a>
            @endcan
            <a href="{{ route('construction.sites.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
        </div>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-body row g-2 small">
                    <div class="col-md-4"><span class="text-muted">{{ __('Démarrage') }}</span><div class="fw-semibold">{{ $site->start_date?->format('d/m/Y') ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Fin prévue') }}</span><div class="fw-semibold">{{ $site->planned_end_date?->format('d/m/Y') ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Fin réelle') }}</span><div class="fw-semibold">{{ $site->actual_end_date?->format('d/m/Y') ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Conducteur de travaux') }}</span><div class="fw-semibold">{{ $site->manager?->name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Maître d\'œuvre') }}</span><div class="fw-semibold">{{ $site->engineer_name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Architecte') }}</span><div class="fw-semibold">{{ $site->architect_name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Ville / adresse') }}</span><div class="fw-semibold">{{ trim(($site->city ?: '') . ' ' . ($site->address ?: '')) ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Retenue de garantie') }}</span><div class="fw-semibold">{{ number_format((float) $site->retention_rate, 2, ',', ' ') }} %</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Avance de démarrage') }}</span><div class="fw-semibold">{{ number_format((float) $site->advance_rate, 2, ',', ' ') }} %</div></div>
                    @if($site->notes)
                    <div class="col-12"><span class="text-muted">{{ __('Notes') }}</span><div>{{ $site->notes }}</div></div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Situation financière') }}</strong></div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Contrat + avenants') }}</span><span class="fw-semibold">{{ number_format($progressSummary['ceiling'], 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Budget') }}</span><span class="fw-semibold">{{ number_format($progressSummary['budget'], 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Coûts réels') }}</span><span class="fw-semibold">{{ number_format($progressSummary['actual'], 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Travaux certifiés') }}</span><span class="fw-semibold">{{ number_format($progressSummary['certified'], 0, ',', ' ') }} FCFA</span></div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Marge prévisionnelle') }}</span><span class="fw-bold {{ $progressSummary['forecast_margin'] < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($progressSummary['forecast_margin'], 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Marge réelle') }}</span><span class="fw-bold {{ $progressSummary['actual_margin'] < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($progressSummary['actual_margin'], 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Retenues cumulées') }}</span><span class="fw-semibold">{{ number_format($progressSummary['retention'], 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Situations facturées impayées') }}</span><span class="fw-semibold text-danger">{{ number_format($progressSummary['unpaid'], 0, ',', ' ') }} FCFA</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <div class="d-flex justify-content-between"><span class="text-muted small">{{ __('Avancement physique') }}</span><strong>{{ number_format($progressSummary['physical_progress'], 1, ',', ' ') }} %</strong></div>
                <div class="progress mt-1" style="height:8px"><div class="progress-bar bg-primary" style="width: {{ min(100, $progressSummary['physical_progress']) }}%"></div></div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <div class="d-flex justify-content-between"><span class="text-muted small">{{ __('Avancement financier') }}</span><strong>{{ number_format($progressSummary['financial_progress'], 1, ',', ' ') }} %</strong></div>
                <div class="progress mt-1" style="height:8px"><div class="progress-bar bg-success" style="width: {{ min(100, $progressSummary['financial_progress']) }}%"></div></div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <div class="d-flex justify-content-between"><span class="text-muted small">{{ __('Consommation budget') }}</span><strong class="{{ $progressSummary['budget_progress'] > 100 ? 'text-danger' : '' }}">{{ number_format($progressSummary['budget_progress'], 1, ',', ' ') }} %</strong></div>
                <div class="progress mt-1" style="height:8px"><div class="progress-bar {{ $progressSummary['budget_progress'] > 100 ? 'bg-danger' : 'bg-warning' }}" style="width: {{ min(100, $progressSummary['budget_progress']) }}%"></div></div>
            </div></div>
        </div>
    </div>

    @can('construction-site-edit')
    @if($site->status?->allowedTransitions())
    <div class="card mb-3">
        <div class="card-body">
            <form action="{{ route('construction.sites.status', $site) }}" method="POST" class="row g-2 align-items-end">
                @csrf @method('PATCH')
                <div class="col-md-4">
                    <label class="form-label">{{ __('Changer le statut du chantier') }}</label>
                    <select name="status" class="form-control form-control-sm">
                        @foreach($site->status->allowedTransitions() as $target)
                            <option value="{{ $target->value }}">{{ $target->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">{{ __('Motif (obligatoire pour une annulation)') }}</label>
                    <input type="text" name="reason" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-sm btn-secondary w-100"><i class="ti ti-arrow-right"></i> {{ __('Appliquer') }}</button>
                </div>
            </form>
        </div>
    </div>
    @endif
    @endcan

    <ul class="nav nav-tabs flex-wrap" role="tablist">
        @foreach([
            'summary' => __('Synthèse'),
            'contract' => __('Contrat'),
            'lots' => __('Lots'),
            'bpu' => __('BPU'),
            'metres' => __('Métrés'),
            'phases' => __('Planning'),
            'daily' => __('Rapports'),
            'statements' => __('Situations'),
            'subcontracts' => __('Sous-traitance'),
            'costs' => __('Coûts'),
            'equipment' => __('Matériel'),
            'labor' => __('Main-d\'œuvre'),
            'reserves' => __('Réserves & réceptions'),
            'variations' => __('Avenants'),
        ] as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}" data-toggle="tab" href="#{{ $key }}" role="tab">{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    <div class="tab-content border border-top-0 rounded-bottom p-3 bg-white">
        <div class="tab-pane fade {{ $tab === 'summary' ? 'show active' : '' }}" id="summary" role="tabpanel">
            @include('construction::backend.sites.partials.summary')
        </div>
        <div class="tab-pane fade {{ $tab === 'contract' ? 'show active' : '' }}" id="contract" role="tabpanel">
            @include('construction::backend.sites.partials.contract')
        </div>
        <div class="tab-pane fade {{ $tab === 'lots' ? 'show active' : '' }}" id="lots" role="tabpanel">
            @include('construction::backend.sites.partials.lots')
        </div>
        <div class="tab-pane fade {{ $tab === 'bpu' ? 'show active' : '' }}" id="bpu" role="tabpanel">
            @include('construction::backend.sites.partials.price-schedule')
        </div>
        <div class="tab-pane fade {{ $tab === 'metres' ? 'show active' : '' }}" id="metres" role="tabpanel">
            @include('construction::backend.sites.partials.metres')
        </div>
        <div class="tab-pane fade {{ $tab === 'phases' ? 'show active' : '' }}" id="phases" role="tabpanel">
            @include('construction::backend.sites.partials.phases')
        </div>
        <div class="tab-pane fade {{ $tab === 'daily' ? 'show active' : '' }}" id="daily" role="tabpanel">
            @include('construction::backend.sites.partials.daily-reports')
        </div>
        <div class="tab-pane fade {{ $tab === 'statements' ? 'show active' : '' }}" id="statements" role="tabpanel">
            @include('construction::backend.sites.partials.statements')
        </div>
        <div class="tab-pane fade {{ $tab === 'subcontracts' ? 'show active' : '' }}" id="subcontracts" role="tabpanel">
            @include('construction::backend.sites.partials.subcontracts')
        </div>
        <div class="tab-pane fade {{ $tab === 'costs' ? 'show active' : '' }}" id="costs" role="tabpanel">
            @include('construction::backend.sites.partials.costs')
        </div>
        <div class="tab-pane fade {{ $tab === 'equipment' ? 'show active' : '' }}" id="equipment" role="tabpanel">
            @include('construction::backend.sites.partials.equipment')
        </div>
        <div class="tab-pane fade {{ $tab === 'labor' ? 'show active' : '' }}" id="labor" role="tabpanel">
            @include('construction::backend.sites.partials.labor')
        </div>
        <div class="tab-pane fade {{ $tab === 'reserves' ? 'show active' : '' }}" id="reserves" role="tabpanel">
            @include('construction::backend.sites.partials.reserves')
        </div>
        <div class="tab-pane fade {{ $tab === 'variations' ? 'show active' : '' }}" id="variations" role="tabpanel">
            @include('construction::backend.sites.partials.variation-orders')
        </div>
    </div>
</section>
@endsection

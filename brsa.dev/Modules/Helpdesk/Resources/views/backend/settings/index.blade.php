@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-settings"></i> {{ __('Paramètres support') }}</h4>
            <small class="text-muted">{{ __('Configuration du module Helpdesk') }}</small>
        </div>
        <a href="{{ route('helpdesk.dashboard') }}" class="btn btn-light">{{ __('Retour au tableau de bord') }}</a>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Données du module') }}</strong></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Tickets') }}</span><span class="fw-semibold">{{ (int) $counts['tickets'] }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Tickets ouverts') }}</span><span class="fw-semibold">{{ (int) $counts['open_tickets'] }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Catégories') }}</span><span class="fw-semibold">{{ (int) $counts['categories'] }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Politiques SLA') }}</span><span class="fw-semibold">{{ (int) $counts['sla_policies'] }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Articles de la base') }}</span><span class="fw-semibold">{{ (int) $counts['kb_articles'] }}</span></div>
                    <hr>
                    <div class="d-grid gap-2">
                        @can('helpdesk-ticket-manage')
                        <a href="{{ route('helpdesk.categories.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Gérer les catégories') }}</a>
                        @endcan
                        @can('helpdesk-sla-manage')
                        <a href="{{ route('helpdesk.sla.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Gérer les politiques SLA') }}</a>
                        @endcan
                        @can('helpdesk-kb-view')
                        <a href="{{ route('helpdesk.kb.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Base de connaissances') }}</a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('SLA par défaut') }}</strong></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('1re réponse') }}</span><span class="fw-semibold">{{ \Modules\Helpdesk\Support\Duration::human($defaults['first_response_minutes']) }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Résolution') }}</span><span class="fw-semibold">{{ \Modules\Helpdesk\Support\Duration::human($defaults['resolution_minutes']) }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Seuil d’alerte') }}</span><span class="fw-semibold">{{ $defaults['alert_percent'] }} %</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Clôture auto après résolution') }}</span><span class="fw-semibold">{{ $defaults['auto_close_hours'] }} h</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Délai de réouverture') }}</span><span class="fw-semibold">{{ $defaults['reopen_days'] }} j</span></div>
                    <div class="py-1"><span class="text-muted">{{ __('Horaires ouvrés') }}</span><div class="fw-semibold small">{{ $businessHours }}</div></div>
                    <div class="py-1"><span class="text-muted">{{ __('Statuts de pause SLA') }}</span><div class="fw-semibold">{{ implode(', ', $defaults['pause_statuses']) ?: '—' }}</div></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Pièces jointes') }}</strong></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Taille maximale') }}</span><span class="fw-semibold">{{ round($attachmentMaxKb / 1024, 1) }} Mo</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Stockage') }}</span><span class="fw-semibold">{{ config('helpdesk.attachments.directory') }}</span></div>
                    <div class="py-1"><span class="text-muted">{{ __('Formats') }}</span><div class="small">{{ implode(', ', (array) config('helpdesk.attachments.mimes', [])) }}</div></div>
                    <hr>
                    <p class="small text-muted mb-0">
                        {{ __('MVP : stockage local sécurisé par ticket. Le branchement GED (document_links) est prévu en phase 2.') }}
                    </p>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Tâches planifiées') }}</strong></div>
                <div class="card-body">
                    <p class="mb-2">{{ __('La commande suivante doit être planifiée (cron scheduler) :') }}</p>
                    <pre class="bg-light p-2 rounded mb-2">php artisan helpdesk:process</pre>
                    <ul class="small text-muted mb-0">
                        <li>{{ __('Clôture automatique 72 h après résolution sans réponse du demandeur (R-HD-04).') }}</li>
                        <li>{{ __('Historisation des dépassements SLA de 1re réponse et de résolution.') }}</li>
                        <li>{{ __('Option --dry-run pour simulation.') }}</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Phase 2 (portail client)') }}</strong></div>
                <div class="card-body">
                    <ul class="small text-muted mb-0">
                        <li>{{ __('Portail client : connexion, mes tickets, nouveau ticket, réponses publiques uniquement (R-HD-07).') }}</li>
                        <li>{{ __('Kanban support et équipes, piping email, escalade multi-niveaux.') }}</li>
                        <li>{{ __('KB publique sur le portail (R-HD-09), enquête CSAT automatique, fusion de tickets, réponses types, suivi du temps.') }}</li>
                        <li>{{ __('Les articles « public » restent exposables sans authentification ; les autres exigent une connexion.') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

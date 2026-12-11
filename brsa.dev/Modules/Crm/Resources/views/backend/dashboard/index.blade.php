@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-users"></i> {{ __('Tableau de bord CRM') }}</h4>
            <small class="text-muted">{{ __('Pipeline, conversion et activité commerciale') }}</small>
        </div>
        <div class="d-flex gap-2">
            @can('crm-lead-create')
            <a href="{{ route('crm.leads.create') }}" class="btn btn-outline-info"><i class="ti ti-user-plus"></i> {{ __('Nouveau prospect') }}</a>
            @endcan
            @can('crm-opportunity-create')
            <a href="{{ route('crm.opportunities.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouvelle opportunité') }}</a>
            @endcan
        </div>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-2">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Valeur du pipeline') }}</div>
                <div class="h5 mb-0">{{ number_format($kpis['pipeline_value'], 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Valeur pondérée') }}</div>
                <div class="h5 mb-0">{{ number_format($kpis['weighted_value'], 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Gagné ce mois') }}</div>
                <div class="h5 mb-0">{{ number_format($kpis['won_this_month'], 0, ',', ' ') }} FCFA</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Taux de gain') }}</div>
                <div class="h5 mb-0">{{ $kpis['win_rate'] }} %</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Conversion prospects') }}</div>
                <div class="h5 mb-0">{{ $kpis['conversion_rate'] }} %</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Activités en retard') }}</div>
                <div class="h5 mb-0 {{ $kpis['overdue_activities'] > 0 ? 'text-danger' : '' }}">{{ $kpis['overdue_activities'] }}</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Pipeline par étape') }}</strong>
                    <small class="text-muted">{{ $defaultPipeline?->name ?? __('Aucun pipeline') }}</small>
                </div>
                <div class="card-body">
                    @forelse($stageSummary as $row)
                        @php
                            $max = max(1, (float) $stageSummary->max('amount'));
                            $width = (float) $row['amount'] > 0 ? max(4, round((float) $row['amount'] / $max * 100)) : 0;
                        @endphp
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold">{{ $row['stage']->name }}
                                    <span class="text-muted">({{ $row['count'] }})</span></span>
                                <span>{{ number_format($row['amount'], 0, ',', ' ') }} FCFA</span>
                            </div>
                            <div class="progress" style="height:10px">
                                <div class="progress-bar" style="width: {{ $width }}%; background-color: {{ $row['stage']->color ?: '#0d6efd' }}"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">{{ __('Configurez un pipeline dans les paramètres CRM.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Opportunités dormantes') }}</strong></div>
                <div class="card-body p-0">
                    <ul class="list-unstyled mb-0">
                        @forelse($dormant->take(8) as $opportunity)
                            <li class="border-bottom px-3 py-2 d-flex justify-content-between align-items-center">
                                <div class="text-truncate">
                                    <a href="{{ route('crm.opportunities.show', $opportunity) }}" class="fw-semibold">{{ $opportunity->name }}</a>
                                    <div class="small text-muted">{{ $opportunity->code }} · {{ $opportunity->stage?->name }}</div>
                                </div>
                                <span class="small text-nowrap">{{ number_format((float) $opportunity->amount_xof, 0, ',', ' ') }}</span>
                            </li>
                        @empty
                            <li class="text-muted text-center py-3">{{ __('Aucune opportunité dormante.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Prochaines activités') }}</strong></div>
                <div class="card-body p-0">
                    <ul class="list-unstyled mb-0">
                        @forelse($upcomingActivities as $activity)
                            <li class="border-bottom px-3 py-2">
                                <div class="d-flex justify-content-between">
                                    <span class="fw-semibold"><i class="ti {{ $activity->typeEnum()?->icon() }}"></i> {{ $activity->subject }}</span>
                                    <span class="small {{ $activity->isOverdue() ? 'text-danger fw-semibold' : 'text-muted' }}">{{ $activity->due_at?->format('d/m/Y H:i') }}</span>
                                </div>
                                <div class="small text-muted">{{ $activity->typeLabel() }} · {{ $activity->user?->name }}</div>
                            </li>
                        @empty
                            <li class="text-muted text-center py-3">{{ __('Aucune activité planifiée.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between">
                    <strong>{{ __('Dernières opportunités') }}</strong>
                    @can('crm-opportunity-view')
                    <a href="{{ route('crm.opportunities.index') }}" class="small">{{ __('Tout voir') }}</a>
                    @endcan
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0 align-middle">
                        <tbody>
                        @forelse($recentOpportunities as $opportunity)
                            <tr>
                                <td>
                                    <a href="{{ route('crm.opportunities.show', $opportunity) }}" class="fw-semibold">{{ $opportunity->name }}</a>
                                    <div class="small text-muted">{{ $opportunity->code }} · {{ $opportunity->owner?->name }}</div>
                                </td>
                                <td><span class="badge bg-{{ $opportunity->statusColor() }}">{{ $opportunity->statusLabel() }}</span></td>
                                <td class="text-end text-nowrap">{{ number_format((float) $opportunity->amount_xof, 0, ',', ' ') }}</td>
                            </tr>
                        @empty
                            <tr><td class="text-muted text-center py-3">{{ __('Aucune opportunité.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <strong>{{ __('Derniers prospects') }}</strong>
                    @can('crm-lead-view')
                    <a href="{{ route('crm.leads.index') }}" class="small">{{ __('Tout voir') }}</a>
                    @endcan
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 align-middle">
                            <thead><tr>
                                <th>{{ __('Code') }}</th><th>{{ __('Nom') }}</th><th>{{ __('Société') }}</th>
                                <th>{{ __('Source') }}</th><th>{{ __('Statut') }}</th><th>{{ __('Responsable') }}</th>
                            </tr></thead>
                            <tbody>
                            @forelse($recentLeads as $lead)
                                <tr>
                                    <td><a href="{{ route('crm.leads.show', $lead) }}" class="fw-semibold">{{ $lead->code }}</a></td>
                                    <td>{{ $lead->name }}</td>
                                    <td>{{ $lead->company_name ?: '—' }}</td>
                                    <td>{{ $lead->source?->name ?: '—' }}</td>
                                    <td><span class="badge bg-{{ $lead->statusColor() }}">{{ $lead->statusLabel() }}</span></td>
                                    <td>{{ $lead->owner?->name ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-muted text-center py-3">{{ __('Aucun prospect.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-chart-bar"></i> {{ __('Rapports support') }}</h4>
            <small class="text-muted">{{ __('Volume, SLA, délais, réouverture et satisfaction') }}</small>
        </div>
        <a href="{{ route('helpdesk.dashboard') }}" class="btn btn-light">{{ __('Retour au tableau de bord') }}</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Du') }}</label>
                    <input type="date" name="from" class="form-control" value="{{ request('from') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Au') }}</label>
                    <input type="date" name="to" class="form-control" value="{{ request('to') }}">
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button class="btn btn-secondary"><i class="ti ti-filter"></i> {{ __('Filtrer') }}</button>
                    <a href="{{ route('helpdesk.reports.index') }}" class="btn btn-light">{{ __('Tout') }}</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Tickets') }}</div>
                <div class="fs-4 fw-bold">{{ number_format($total, 0, ',', ' ') }}</div>
                <div class="small text-muted">{{ __('dont :count ouverts', ['count' => $open]) }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Respect SLA 1re réponse') }}</div>
                <div class="fs-4 fw-bold">{{ $firstResponseRate !== null ? $firstResponseRate . ' %' : '—' }}</div>
                <div class="small text-muted">{{ __('Répondus dans le délai / répondus') }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Respect SLA résolution') }}</div>
                <div class="fs-4 fw-bold">{{ $resolutionRate !== null ? $resolutionRate . ' %' : '—' }}</div>
                <div class="small text-muted">{{ __('Résolus dans le délai / résolus') }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('CSAT moyen') }}</div>
                <div class="fs-4 fw-bold">{{ $csat !== null ? number_format((float) $csat, 2, ',', ' ') . ' / 5' : '—' }}</div>
                <div class="small text-muted">{{ __('Taux de réouverture : :rate %', ['rate' => $reopenRate]) }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Temps moyen 1re réponse') }}</div>
                <div class="fs-5 fw-bold">{{ \Modules\Helpdesk\Support\Duration::human($avgFirstResponse) }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ __('Temps moyen de résolution') }}</div>
                <div class="fs-5 fw-bold">{{ \Modules\Helpdesk\Support\Duration::human($avgResolution) }}</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Par statut') }}</strong></div>
                <div class="card-body">
                    @forelse($byStatus as $key => $count)
                        <div class="d-flex justify-content-between py-1">
                            <span class="badge bg-{{ \Modules\Helpdesk\Enums\TicketStatus::tryFrom($key)?->color() ?? 'secondary' }}">
                                {{ \Modules\Helpdesk\Enums\TicketStatus::tryFrom($key)?->label() ?? $key }}
                            </span>
                            <span class="fw-semibold">{{ $count }}</span>
                        </div>
                    @empty
                        <div class="text-muted">{{ __('Aucune donnée.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Par priorité') }}</strong></div>
                <div class="card-body">
                    @forelse($byPriority as $key => $count)
                        <div class="d-flex justify-content-between py-1">
                            <span class="badge bg-{{ \Modules\Helpdesk\Enums\TicketPriority::tryFrom($key)?->color() ?? 'secondary' }}">
                                {{ \Modules\Helpdesk\Enums\TicketPriority::tryFrom($key)?->label() ?? $key }}
                            </span>
                            <span class="fw-semibold">{{ $count }}</span>
                        </div>
                    @empty
                        <div class="text-muted">{{ __('Aucune donnée.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Volume mensuel (6 derniers mois)') }}</strong></div>
                <div class="card-body">
                    @forelse($monthly as $month => $count)
                        <div class="d-flex justify-content-between py-1">
                            <span>{{ $month }}</span>
                            <span class="fw-semibold">{{ $count }}</span>
                        </div>
                    @empty
                        <div class="text-muted">{{ __('Aucune donnée.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Top catégories') }}</strong></div>
                <div class="card-body">
                    @forelse($byCategory as $categoryId => $count)
                        <div class="d-flex justify-content-between py-1">
                            <span>{{ $categoryId ? ($categoryNames[$categoryId] ?? __('Catégorie #:id', ['id' => $categoryId])) : __('Non catégorisé') }}</span>
                            <span class="fw-semibold">{{ $count }}</span>
                        </div>
                    @empty
                        <div class="text-muted">{{ __('Aucune donnée.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Backlog par agent') }}</strong></div>
                <div class="card-body">
                    @forelse($byAgent as $agentId => $count)
                        <div class="d-flex justify-content-between py-1">
                            <span>{{ $agentId ? ($agentNames[$agentId] ?? __('Agent #:id', ['id' => $agentId])) : __('Non assigné') }}</span>
                            <span class="fw-semibold">{{ $count }}</span>
                        </div>
                    @empty
                        <div class="text-muted">{{ __('Aucune donnée.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

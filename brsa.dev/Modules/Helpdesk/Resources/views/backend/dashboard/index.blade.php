@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-headset"></i> {{ __('Tableau de bord support') }}</h4>
            <small class="text-muted">{{ __('Tickets, SLA et charge des agents') }}</small>
        </div>
        <div class="d-flex gap-2">
            @can('helpdesk-ticket-create')
            <a href="{{ route('helpdesk.tickets.create') }}" class="btn btn-info">
                <i class="ti ti-plus"></i> {{ __('Nouveau ticket') }}
            </a>
            @endcan
            @can('helpdesk-report-view')
            <a href="{{ route('helpdesk.reports.index') }}" class="btn btn-outline-secondary">
                <i class="ti ti-chart-bar"></i> {{ __('Rapports') }}
            </a>
            @endcan
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Tickets ouverts') }}</div>
                    <div class="fs-4 fw-bold">{{ number_format($openCount, 0, ',', ' ') }}</div>
                    <div class="small text-muted">{{ __(':count m’étant assignés', ['count' => $myOpen]) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Non assignés') }}</div>
                    <div class="fs-4 fw-bold text-info">{{ number_format($unassigned, 0, ',', ' ') }}</div>
                    <div class="small text-muted">{{ __('À qualifier') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('SLA 1re réponse dépassé') }}</div>
                    <div class="fs-4 fw-bold text-danger">{{ number_format($overdueFirst, 0, ',', ' ') }}</div>
                    <div class="small text-muted">{{ __('Sans réponse publique') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('SLA résolution dépassé') }}</div>
                    <div class="fs-4 fw-bold text-danger">{{ number_format($overdueResolution, 0, ',', ' ') }}</div>
                    <div class="small text-muted">{{ __('Hors résolus / clôturés') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('Temps moyen 1re réponse') }}</div>
                    <div class="fs-5 fw-bold">{{ \Modules\Helpdesk\Support\Duration::human($avgFirstResponse) }}</div>
                    <div class="small text-muted">{{ __('Depuis la création') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ __('CSAT moyen') }}</div>
                    <div class="fs-5 fw-bold">
                        {{ $csat !== null ? number_format((float) $csat, 2, ',', ' ') . ' / 5' : '—' }}
                    </div>
                    <div class="small text-muted">{{ __('Satisfaction client') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Derniers tickets') }}</strong>
                    <a href="{{ route('helpdesk.tickets.index') }}" class="small">{{ __('Tout voir') }}</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Code') }}</th>
                                    <th>{{ __('Sujet') }}</th>
                                    <th>{{ __('Statut') }}</th>
                                    <th>{{ __('Priorité') }}</th>
                                    <th>{{ __('Agent') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recent as $ticket)
                                <tr>
                                    <td class="fw-semibold">
                                        <a href="{{ route('helpdesk.tickets.show', $ticket) }}">{{ $ticket->code }}</a>
                                    </td>
                                    <td class="text-truncate" style="max-width:280px">{{ $ticket->subject }}</td>
                                    <td>
                                        <span class="badge bg-{{ $ticket->statusEnum()->color() }}">{{ $ticket->statusLabel() }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $ticket->priorityEnum()->color() }}">{{ $ticket->priorityLabel() }}</span>
                                    </td>
                                    <td>{{ $ticket->assignee?->name ?: '—' }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">{{ __('Aucun ticket pour le moment.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('SLA en approche (24 h)') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        @forelse($atRisk as $ticket)
                        <li class="border-bottom py-2">
                            <div class="d-flex justify-content-between gap-2">
                                <a href="{{ route('helpdesk.tickets.show', $ticket) }}" class="fw-semibold text-truncate">{{ $ticket->code }}</a>
                                <small class="text-muted">{{ $ticket->resolution_due_at?->format('d/m H:i') }}</small>
                            </div>
                            <div class="small text-muted text-truncate">{{ $ticket->subject }}</div>
                            <div class="progress mt-1" style="height:6px">
                                <div class="progress-bar bg-{{ $ticket->slaBadgeColor('resolution') }}" style="width: {{ $ticket->slaProgress('resolution') ?? 0 }}%"></div>
                            </div>
                        </li>
                        @empty
                        <li class="text-muted text-center py-3">{{ __('Aucune échéance proche.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Répartition par statut') }}</strong></div>
                <div class="card-body">
                    @foreach($statuses as $key => $label)
                    <div class="d-flex justify-content-between align-items-center py-1">
                        <span class="badge bg-{{ \Modules\Helpdesk\Enums\TicketStatus::tryFrom($key)?->color() ?? 'secondary' }}">{{ $label }}</span>
                        <span class="fw-semibold">{{ (int) ($byStatus[$key] ?? 0) }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Répartition par priorité') }}</strong></div>
                <div class="card-body">
                    @foreach($priorities as $key => $label)
                    <div class="d-flex justify-content-between align-items-center py-1">
                        <span class="badge bg-{{ \Modules\Helpdesk\Enums\TicketPriority::tryFrom($key)?->color() ?? 'secondary' }}">{{ $label }}</span>
                        <span class="fw-semibold">{{ (int) ($byPriority[$key] ?? 0) }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Charge par agent') }}</strong></div>
                <div class="card-body">
                    @forelse($agentLoad as $row)
                    <div class="d-flex justify-content-between align-items-center py-1">
                        <span>{{ $agentNames[$row->assigned_to] ?? __('Agent #:id', ['id' => $row->assigned_to]) }}</span>
                        <span class="badge bg-primary">{{ (int) $row->total }}</span>
                    </div>
                    @empty
                    <div class="text-muted text-center py-3">{{ __('Aucun ticket assigné.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

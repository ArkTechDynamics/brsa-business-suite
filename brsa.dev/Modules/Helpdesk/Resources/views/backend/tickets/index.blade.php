@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-ticket"></i> {{ __('Tickets support') }}</h4>
            <small class="text-muted">{{ __('Suivi des demandes clients et internes') }}</small>
        </div>
        <div class="d-flex gap-2">
            @can('helpdesk-ticket-create')
            <a href="{{ route('helpdesk.tickets.create') }}" class="btn btn-info">
                <i class="ti ti-plus"></i> {{ __('Nouveau ticket') }}
            </a>
            @endcan
        </div>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                           placeholder="{{ __('Code, sujet, contact…') }}">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="priority" class="form-control">
                        <option value="">{{ __('Toutes priorités') }}</option>
                        @foreach($priorities as $key => $label)
                            <option value="{{ $key }}" @selected(request('priority') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="assigned_to" class="form-control">
                        <option value="">{{ __('Tous les agents') }}</option>
                        <option value="unassigned" @selected(request('assigned_to') === 'unassigned')>{{ __('Non assignés') }}</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" @selected((string) request('assigned_to') === (string) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="category_id" class="form-control">
                        <option value="">{{ __('Toutes catégories') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <select name="sla" class="form-control">
                        <option value="">{{ __('SLA') }}</option>
                        <option value="first_response_overdue" @selected(request('sla') === 'first_response_overdue')>{{ __('1re réponse dépassée') }}</option>
                        <option value="resolution_overdue" @selected(request('sla') === 'resolution_overdue')>{{ __('Résolution dépassée') }}</option>
                        <option value="at_risk" @selected(request('sla') === 'at_risk')>{{ __('À risque') }}</option>
                        <option value="on_track" @selected(request('sla') === 'on_track')>{{ __('Dans les délais') }}</option>
                    </select>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-secondary" type="submit"><i class="ti ti-search"></i> {{ __('Rechercher') }}</button>
                    <label class="btn btn-outline-secondary mb-0">
                        <input type="checkbox" name="mine" value="1" @checked(request()->boolean('mine'))> {{ __('Mes tickets') }}
                    </label>
                    <a href="{{ route('helpdesk.tickets.index') }}" class="btn btn-light">{{ __('Réinitialiser') }}</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Sujet / demandeur') }}</th>
                            <th>{{ __('Catégorie') }}</th>
                            <th>{{ __('Priorité') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Agent') }}</th>
                            <th>{{ __('SLA') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tickets as $ticket)
                        <tr>
                            <td>
                                <a href="{{ route('helpdesk.tickets.show', $ticket) }}" class="fw-semibold">{{ $ticket->code }}</a>
                                <div class="text-muted small">{{ $ticket->created_at?->format('d/m/Y') }}</div>
                            </td>
                            <td style="max-width:300px">
                                <div class="text-truncate fw-semibold">{{ $ticket->subject }}</div>
                                <div class="text-muted small text-truncate">{{ $ticket->requesterName() }}</div>
                            </td>
                            <td>{{ $ticket->category?->name ?: '—' }}</td>
                            <td><span class="badge bg-{{ $ticket->priorityEnum()->color() }}">{{ $ticket->priorityLabel() }}</span></td>
                            <td><span class="badge bg-{{ $ticket->statusEnum()->color() }}">{{ $ticket->statusLabel() }}</span></td>
                            <td>{{ $ticket->assignee?->name ?: '—' }}</td>
                            <td style="min-width:150px">
                                @if($ticket->resolution_due_at)
                                    <span class="badge bg-{{ $ticket->isResolutionBreached() ? 'danger' : $ticket->slaBadgeColor('resolution') }}">
                                        <i class="ti ti-clock"></i> {{ $ticket->resolution_due_at->format('d/m H:i') }}
                                    </span>
                                @endif
                                @if($ticket->first_response_due_at && !$ticket->first_responded_at)
                                    <span class="badge bg-{{ $ticket->isFirstResponseBreached() ? 'danger' : 'light text-dark' }}">
                                        <i class="ti ti-message"></i> {{ $ticket->first_response_due_at->format('d/m H:i') }}
                                    </span>
                                @endif
                                @if(!$ticket->resolution_due_at)
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('helpdesk.tickets.show', $ticket) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('helpdesk-ticket-delete')
                                <form action="{{ route('helpdesk.tickets.destroy', $ticket) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer ce ticket ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Supprimer') }}"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucun ticket ne correspond à ces filtres.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $tickets->links() }}
        </div>
    </div>
</section>
@endsection

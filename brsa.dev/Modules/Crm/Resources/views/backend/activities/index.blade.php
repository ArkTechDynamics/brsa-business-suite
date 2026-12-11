@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-calendar-event"></i> {{ __('Activités') }}</h4>
            <small class="text-muted">{{ __('Appels, réunions, emails, visites et relances') }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('crm.activities.index', ['scope' => 'overdue']) }}" class="btn btn-outline-danger">
                <i class="ti ti-alarm"></i> {{ __('En retard') }} ({{ $counts['overdue'] }})
            </a>
            <a href="{{ route('crm.activities.index', ['status' => 'completed']) }}" class="btn btn-outline-success">
                <i class="ti ti-check"></i> {{ __('Terminées') }} ({{ $counts['completed'] }})
            </a>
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

    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Planifier une activité') }}</strong></div>
        <div class="card-body">
            <form action="{{ route('crm.activities.store') }}" method="POST" class="row g-2">
                @csrf
                <div class="col-md-4">
                    <select name="entity" class="form-control form-control-sm" required>
                        <option value="">— {{ __('Fiche liée') }} —</option>
                        @if($leads->count())
                            <optgroup label="{{ __('Prospects') }}">
                                @foreach($leads as $lead)
                                    <option value="lead:{{ $lead->id }}">{{ $lead->code }} · {{ $lead->name }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if($opportunities->count())
                            <optgroup label="{{ __('Opportunités') }}">
                                @foreach($opportunities as $opportunity)
                                    <option value="opportunity:{{ $opportunity->id }}">{{ $opportunity->code }} · {{ $opportunity->name }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="activity_type" class="form-control form-control-sm">
                        @foreach($types as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <input type="text" name="subject" required class="form-control form-control-sm" placeholder="{{ __('Objet de l\'activité') }}">
                </div>
                <div class="col-md-3">
                    <input type="datetime-local" name="due_at" required class="form-control form-control-sm" value="{{ now()->format('Y-m-d\TH:i') }}">
                </div>
                <div class="col-md-3">
                    <input type="datetime-local" name="remind_at" class="form-control form-control-sm" placeholder="{{ __('Rappel') }}">
                </div>
                <div class="col-md-2">
                    <input type="number" min="0" name="duration_minutes" class="form-control form-control-sm" placeholder="{{ __('Durée (min)') }}">
                </div>
                @if($users->count())
                <div class="col-md-2">
                    <select name="user_id" class="form-control form-control-sm">
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" @selected(auth()->id() === $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-md-2">
                    <button class="btn btn-sm btn-info w-100"><i class="ti ti-plus"></i> {{ __('Planifier') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Objet ou description…') }}">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Statut') }}</option>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="activity_type" class="form-control">
                        <option value="">{{ __('Type') }}</option>
                        @foreach($types as $key => $label)
                            <option value="{{ $key }}" @selected(request('activity_type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="scope" class="form-control">
                        <option value="">{{ __('À traiter') }}</option>
                        <option value="overdue" @selected(request('scope') === 'overdue')>{{ __('En retard') }}</option>
                        <option value="all" @selected(request('scope') === 'all')>{{ __('Tout') }}</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-secondary w-100" type="submit"><i class="ti ti-search"></i> {{ __('Rechercher') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Échéance') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Objet') }}</th>
                            <th>{{ __('Fiche liée') }}</th>
                            <th>{{ __('Assignée à') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($activities as $activity)
                        <tr>
                            <td class="{{ $activity->isOverdue() ? 'text-danger fw-semibold' : '' }}">
                                {{ $activity->due_at?->format('d/m/Y H:i') }}
                            </td>
                            <td><i class="ti {{ $activity->typeEnum()?->icon() }}"></i> {{ $activity->typeLabel() }}</td>
                            <td>
                                <div class="fw-semibold">{{ $activity->subject }}</div>
                                @if($activity->outcome)
                                    <div class="small text-muted">{{ __('Compte rendu') }} : {{ $activity->outcome }}</div>
                                @endif
                            </td>
                            <td class="small">
                                @php($related = $activity->activityable)
                                @if($related instanceof \Modules\Crm\Entities\Lead)
                                    <a href="{{ route('crm.leads.show', $related) }}">{{ $related->code }}</a>
                                @elseif($related instanceof \Modules\Crm\Entities\Opportunity)
                                    <a href="{{ route('crm.opportunities.show', $related) }}">{{ $related->code }}</a>
                                @elseif($related instanceof \App\Models\Customer)
                                    {{ $related->company_name ?: $related->name }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="small">{{ $activity->user?->name ?: '—' }}</td>
                            <td><span class="badge bg-{{ $activity->statusColor() }}">{{ $activity->statusLabel() }}</span></td>
                            <td class="text-end">
                                @if($activity->status === 'planned')
                                    <button class="btn btn-sm btn-outline-success" type="button" data-toggle="collapse" data-target="#complete-{{ $activity->id }}">
                                        <i class="ti ti-check"></i>
                                    </button>
                                    <form action="{{ route('crm.activities.update', $activity) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Annuler cette activité ?') }}')">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="status" value="cancelled">
                                        <button class="btn btn-sm btn-outline-secondary"><i class="ti ti-x"></i></button>
                                    </form>
                                @else
                                    <span class="small text-muted">{{ $activity->completed_at?->format('d/m/Y') ?: '—' }}</span>
                                @endif
                            </td>
                        </tr>
                        @if($activity->status === 'planned')
                            <tr class="collapse" id="complete-{{ $activity->id }}">
                                <td colspan="7">
                                    <form action="{{ route('crm.activities.complete', $activity) }}" method="POST" class="row g-2">
                                        @csrf
                                        <div class="col-md-7">
                                            <input type="text" name="outcome" required class="form-control form-control-sm" placeholder="{{ __('Compte rendu') }}">
                                        </div>
                                        <div class="col-md-2">
                                            <input type="number" min="0" name="duration_minutes" class="form-control form-control-sm" placeholder="{{ __('Durée (min)') }}">
                                        </div>
                                        <div class="col-md-3">
                                            <button class="btn btn-sm btn-success w-100">{{ __('Terminer') }}</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Aucune activité.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            {{ $activities->links() }}
        </div>
    </div>
</section>
@endsection

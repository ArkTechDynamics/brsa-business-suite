<div class="card h-100">
    <div class="card-header"><strong>{{ __('Activités') }}</strong></div>
    <div class="card-body">
        <ul class="list-unstyled mb-3">
            @forelse($activities as $activity)
                <li class="border-bottom py-2">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <i class="ti {{ $activity->typeEnum()?->icon() }}"></i>
                            <span class="fw-semibold">{{ $activity->subject }}</span>
                            <span class="badge bg-{{ $activity->statusColor() }}">{{ $activity->statusLabel() }}</span>
                            @if($activity->isOverdue())
                                <span class="badge bg-danger">{{ __('En retard') }}</span>
                            @endif
                            <div class="small text-muted">
                                {{ $activity->typeLabel() }} · {{ $activity->due_at?->format('d/m/Y H:i') }}
                                @if($activity->user) · {{ $activity->user->name }} @endif
                            </div>
                            @if($activity->outcome)
                                <div class="small"><span class="text-muted">{{ __('Compte rendu') }} :</span> {{ $activity->outcome }}</div>
                            @endif
                        </div>
                        @if($activity->status === 'planned')
                            @can('crm-activity-manage')
                            <div class="text-end text-nowrap">
                                <button class="btn btn-sm btn-outline-success" type="button" data-toggle="collapse" data-target="#complete-activity-{{ $activity->id }}">
                                    <i class="ti ti-check"></i>
                                </button>
                                <form action="{{ route('crm.activities.update', $activity) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Annuler cette activité ?') }}')">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="cancelled">
                                    <button class="btn btn-sm btn-outline-secondary"><i class="ti ti-x"></i></button>
                                </form>
                            </div>
                            @endcan
                        @endif
                    </div>
                    @if($activity->status === 'planned')
                        @can('crm-activity-manage')
                        <div class="collapse mt-2" id="complete-activity-{{ $activity->id }}">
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
                        </div>
                        @endcan
                    @endif
                </li>
            @empty
                <li class="text-muted text-center py-2">{{ __('Aucune activité.') }}</li>
            @endforelse
        </ul>

        @can('crm-activity-manage')
        <form action="{{ route('crm.activities.store') }}" method="POST" class="row g-2">
            @csrf
            <input type="hidden" name="activityable_type" value="{{ $activityableType }}">
            <input type="hidden" name="activityable_id" value="{{ $activityableId }}">
            <div class="col-md-4">
                <select name="activity_type" class="form-control form-control-sm">
                    @foreach($activityTypes as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-8">
                <input type="text" name="subject" required class="form-control form-control-sm" placeholder="{{ __('Objet de l\'activité') }}">
            </div>
            <div class="col-md-4">
                <input type="datetime-local" name="due_at" required class="form-control form-control-sm" value="{{ now()->format('Y-m-d\TH:i') }}">
            </div>
            <div class="col-md-4">
                <select name="user_id" class="form-control form-control-sm">
                    @foreach($users as $activityUser)
                        <option value="{{ $activityUser->id }}" @selected(auth()->id() === $activityUser->id)>{{ $activityUser->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <button class="btn btn-sm btn-info w-100"><i class="ti ti-plus"></i> {{ __('Planifier') }}</button>
            </div>
        </form>
        @endcan
    </div>
</div>

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-1">
                <span class="text-muted">{{ $ticket->code }}</span> · {{ $ticket->subject }}
            </h4>
            <div class="d-flex gap-2 flex-wrap align-items-center">
                <span class="badge bg-{{ $ticket->statusEnum()->color() }}">{{ $ticket->statusLabel() }}</span>
                <span class="badge bg-{{ $ticket->priorityEnum()->color() }}">{{ $ticket->priorityLabel() }}</span>
                <span class="badge bg-light text-dark">{{ $ticket->sourceEnum()->label() }}</span>
                @if($ticket->category)
                    <span class="badge bg-light text-dark">{{ $ticket->category->name }}</span>
                @endif
                @if($ticket->assignee)
                    <span class="small text-muted"><i class="ti ti-user"></i> {{ $ticket->assignee->name }}</span>
                @endif
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('helpdesk.tickets.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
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

    <div class="row g-3">
        <div class="col-lg-8">
            {{-- Description --}}
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>{{ __('Description') }}</strong>
                    <span class="text-muted small">{{ $ticket->created_at?->format('d/m/Y H:i') }} · {{ $ticket->creator?->name }}</span>
                </div>
                <div class="card-body">
                    <div class="mb-3">{!! nl2br(e($ticket->description)) !!}</div>
                    <div class="row g-2 small">
                        <div class="col-md-4">
                            <span class="text-muted">{{ __('Demandeur') }}</span>
                            <div class="fw-semibold">{{ $ticket->requesterName() }}</div>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted">{{ __('Email') }}</span>
                            <div>{{ $ticket->contact_email ?: ($ticket->customer?->email ?: '—') }}</div>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted">{{ __('Téléphone') }}</span>
                            <div>{{ $ticket->contact_phone ?: ($ticket->customer?->phone_number ?: '—') }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Modification --}}
            @can('helpdesk-ticket-manage')
            <div class="card mb-3">
                <div class="card-header">
                    <a data-toggle="collapse" href="#ticket-edit" class="text-decoration-none">
                        <i class="ti ti-edit"></i> {{ __('Modifier les informations du ticket') }}
                    </a>
                </div>
                <div id="ticket-edit" class="collapse">
                    <div class="card-body">
                        <form action="{{ route('helpdesk.tickets.update', $ticket) }}" method="POST">
                            @csrf @method('PUT')
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">{{ __('Sujet') }}</label>
                                    <input type="text" name="subject" class="form-control" maxlength="191" value="{{ $ticket->subject }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">{{ __('Description') }}</label>
                                    <textarea name="description" rows="4" class="form-control">{{ $ticket->description }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Catégorie') }}</label>
                                    <select name="category_id" class="form-control">
                                        <option value="">{{ __('— Non catégorisé —') }}</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}" @selected((int) $ticket->category_id === (int) $category->id)>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Priorité') }}</label>
                                    <select name="priority" class="form-control">
                                        @foreach($priorities as $key => $label)
                                            <option value="{{ $key }}" @selected($ticket->priority === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Client') }}</label>
                                    <select name="customer_id" class="form-control">
                                        <option value="">{{ __('— Aucun —') }}</option>
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}" @selected((int) $ticket->customer_id === (int) $customer->id)>{{ $customer->company_name ?: $customer->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Étiquettes') }}</label>
                                    <input type="text" name="tags" class="form-control" maxlength="255" value="{{ $ticket->tags }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Projet') }}</label>
                                    <select name="project_id" class="form-control">
                                        <option value="">{{ __('— Aucun —') }}</option>
                                        @foreach($projects as $project)
                                            <option value="{{ $project->id }}" @selected((int) $ticket->project_id === (int) $project->id)>{{ $project->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Vente / facture') }}</label>
                                    <select name="sale_id" class="form-control">
                                        <option value="">{{ __('— Aucune —') }}</option>
                                        @foreach($sales as $sale)
                                            <option value="{{ $sale->id }}" @selected((int) $ticket->sale_id === (int) $sale->id)>{{ $sale->reference_no }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Satisfaction (1-5)') }}</label>
                                    <input type="number" min="1" max="5" name="satisfaction_rating" class="form-control" value="{{ $ticket->satisfaction_rating }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Commentaire satisfaction') }}</label>
                                    <input type="text" name="satisfaction_comment" class="form-control" maxlength="500" value="{{ $ticket->satisfaction_comment }}">
                                </div>
                            </div>
                            <button class="btn btn-info mt-3"><i class="ti ti-device-floppy"></i> {{ __('Enregistrer') }}</button>
                        </form>
                    </div>
                </div>
            </div>
            @endcan

            {{-- Conversation --}}
            <div class="card mb-3">
                <div class="card-header"><strong>{{ __('Conversation') }}</strong></div>
                <div class="card-body">
                    @forelse($ticket->replies as $reply)
                        <div class="border rounded p-3 mb-3 {{ $reply->is_internal_note ? 'border-warning' : '' }}">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-{{ $reply->authorBadge() }}">{{ $reply->authorName() }}</span>
                                    @if($reply->is_internal_note)
                                        <span class="badge bg-warning text-dark"><i class="ti ti-lock"></i> {{ __('Note interne') }}</span>
                                    @endif
                                </div>
                                <small class="text-muted">{{ $reply->created_at?->format('d/m/Y H:i') }}</small>
                            </div>
                            <div class="mt-2">{!! nl2br(e($reply->body)) !!}</div>
                            @if($reply->attachments->isNotEmpty())
                                <ul class="list-unstyled mt-2 mb-0 small">
                                    @foreach($reply->attachments as $attachment)
                                        <li>
                                            <i class="ti ti-paperclip"></i>
                                            <a href="{{ route('helpdesk.tickets.attachments.download', [$ticket, $attachment]) }}">{{ $attachment->file_name }}</a>
                                            <span class="text-muted">({{ $attachment->humanSize() }})</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted">{{ __('Aucune réponse pour le moment.') }}</p>
                    @endforelse

                    @can('helpdesk-ticket-reply')
                        <form action="{{ route('helpdesk.tickets.reply', $ticket) }}" method="POST" enctype="multipart/form-data" class="mt-3">
                            @csrf
                            <textarea name="body" rows="4" class="form-control mb-2" required
                                      placeholder="{{ __('Réponse publique au demandeur…') }}"></textarea>
                            <input type="file" name="attachments[]" multiple class="form-control mb-2">
                            <button class="btn btn-info"><i class="ti ti-send"></i> {{ __('Envoyer la réponse') }}</button>
                        </form>

                        <hr>
                        <button class="btn btn-sm btn-outline-warning" data-toggle="collapse" data-target="#internal-note">
                            <i class="ti ti-lock"></i> {{ __('Ajouter une note interne') }}
                        </button>
                        <div id="internal-note" class="collapse mt-2">
                            <form action="{{ route('helpdesk.tickets.note', $ticket) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <textarea name="body" rows="3" class="form-control mb-2" required
                                          placeholder="{{ __('Note visible uniquement par l’équipe support…') }}"></textarea>
                                <input type="file" name="attachments[]" multiple class="form-control mb-2">
                                <button class="btn btn-warning"><i class="ti ti-lock"></i> {{ __('Ajouter la note') }}</button>
                            </form>
                        </div>
                    @endcan
                </div>
            </div>

            {{-- Pièces jointes hors réponses --}}
            @php($directAttachments = $ticket->attachments->whereNull('ticket_reply_id'))
            <div class="card mb-3">
                <div class="card-header"><strong>{{ __('Pièces jointes du ticket') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-3">
                        @forelse($directAttachments as $attachment)
                            <li class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                                <div class="text-truncate">
                                    <i class="ti ti-file"></i>
                                    <a href="{{ route('helpdesk.tickets.attachments.download', [$ticket, $attachment]) }}">{{ $attachment->file_name }}</a>
                                    <span class="text-muted small">({{ $attachment->humanSize() }})</span>
                                    <small class="text-muted d-block">{{ $attachment->uploader?->name }} · {{ $attachment->created_at?->format('d/m/Y H:i') }}</small>
                                </div>
                                @can('helpdesk-ticket-reply')
                                <form action="{{ route('helpdesk.tickets.attachments.destroy', [$ticket, $attachment]) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer cette pièce jointe ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </li>
                        @empty
                            <li class="text-muted text-center py-2">{{ __('Aucune pièce jointe directe.') }}</li>
                        @endforelse
                    </ul>

                    @can('helpdesk-ticket-reply')
                    <form action="{{ route('helpdesk.tickets.attachments.store', $ticket) }}" method="POST" enctype="multipart/form-data" class="row g-2">
                        @csrf
                        <div class="col-md-9"><input type="file" name="attachments[]" multiple required class="form-control form-control-sm"></div>
                        <div class="col-md-3"><button class="btn btn-sm btn-info w-100"><i class="ti ti-upload"></i> {{ __('Ajouter') }}</button></div>
                    </form>
                    @endcan
                </div>
            </div>

            {{-- Historique --}}
            <div class="card">
                <div class="card-header"><strong>{{ __('Historique') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        @forelse($activities as $activity)
                            <li class="border-bottom py-2">
                                <div class="d-flex justify-content-between">
                                    <span class="fw-semibold">{{ $activity->actionLabel() }}</span>
                                    <small class="text-muted">{{ $activity->created_at?->format('d/m/Y H:i') }}</small>
                                </div>
                                <div class="small text-muted">
                                    {{ $activity->actorName() }}
                                    @if($activity->old_value || $activity->new_value)
                                        · {{ $activity->old_value ?: '∅' }} → {{ $activity->new_value ?: '∅' }}
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="text-muted">{{ __('Aucun évènement.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            {{-- Pilotage --}}
            <div class="card mb-3">
                <div class="card-header"><strong>{{ __('Pilotage') }}</strong></div>
                <div class="card-body">
                    @can('helpdesk-ticket-manage')
                        @if($allowedStatuses)
                            <form action="{{ route('helpdesk.tickets.status', $ticket) }}" method="POST" class="mb-3">
                                @csrf
                                <label class="form-label">{{ __('Changer le statut') }}</label>
                                <select name="status" class="form-control form-control-sm mb-2">
                                    @foreach($allowedStatuses as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-primary w-100">{{ __('Appliquer') }}</button>
                            </form>
                        @else
                            <p class="text-muted small">{{ __('Aucune transition de statut disponible.') }}</p>
                        @endif

                        <div class="d-flex flex-wrap gap-2 mb-3">
                            @if(!in_array($ticket->status, ['resolved', 'closed'], true))
                                <form action="{{ route('helpdesk.tickets.resolve', $ticket) }}" method="POST">
                                    @csrf
                                    <button class="btn btn-sm btn-success"><i class="ti ti-check"></i> {{ __('Résoudre') }}</button>
                                </form>
                            @endif
                            @if(in_array($ticket->status, ['resolved', 'open', 'pending', 'on_hold', 'reopened'], true))
                                <form action="{{ route('helpdesk.tickets.close', $ticket) }}" method="POST" onsubmit="return confirm('{{ __('Clôturer ce ticket ?') }}')">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-dark"><i class="ti ti-archive"></i> {{ __('Clôturer') }}</button>
                                </form>
                            @endif
                            @if(in_array($ticket->status, ['resolved', 'closed'], true))
                                <form action="{{ route('helpdesk.tickets.reopen', $ticket) }}" method="POST">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger"><i class="ti ti-refresh"></i> {{ __('Réouvrir') }}</button>
                                </form>
                            @endif
                        </div>
                    @endcan

                    @can('helpdesk-ticket-assign')
                        <form action="{{ route('helpdesk.tickets.assign', $ticket) }}" method="POST" class="mb-3">
                            @csrf
                            <label class="form-label">{{ __('Assignation') }}</label>
                            <select name="assigned_to" class="form-control form-control-sm mb-2">
                                <option value="">{{ __('— Non assigné —') }}</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" @selected((int) $ticket->assigned_to === (int) $user->id)>{{ $user->name }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-outline-info w-100">{{ __('Assigner') }}</button>
                        </form>
                    @endcan

                    <ul class="list-unstyled small mb-0">
                        <li class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Catégorie') }}</span><span>{{ $ticket->category?->name ?: '—' }}</span></li>
                        <li class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Client') }}</span><span>{{ $ticket->customer?->company_name ?: ($ticket->customer?->name ?: '—') }}</span></li>
                        <li class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Projet') }}</span><span>{{ $ticket->project?->title ?: '—' }}</span></li>
                        <li class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Vente') }}</span><span>{{ $ticket->sale?->reference_no ?: '—' }}</span></li>
                        <li class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Dernière réponse') }}</span><span>{{ $ticket->last_reply_at?->format('d/m/Y H:i') ?: '—' }}</span></li>
                        <li class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Réouvert le') }}</span><span>{{ $ticket->reopened_at?->format('d/m/Y H:i') ?: '—' }}</span></li>
                    </ul>
                </div>
            </div>

            {{-- SLA --}}
            <div class="card mb-3">
                <div class="card-header"><strong>{{ __('Échéances SLA') }}</strong></div>
                <div class="card-body">
                    @php
                        $firstPercent = $ticket->slaProgress('first_response');
                        $resolutionPercent = $ticket->slaProgress('resolution');
                    @endphp
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">{{ __('Politique') }}</span>
                        <span class="fw-semibold">{{ $ticket->slaPolicy?->name ?: __('Par défaut') }}</span>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">{{ __('1re réponse') }}</span>
                            <span>{{ $ticket->first_responded_at?->format('d/m H:i') ?: ($ticket->first_response_due_at?->format('d/m/Y H:i') ?? '—') }}</span>
                        </div>
                        <div class="progress mt-1" style="height:6px">
                            <div class="progress-bar bg-{{ $ticket->slaBadgeColor('first_response') }}" style="width: {{ $firstPercent ?? 0 }}%"></div>
                        </div>
                        <small class="text-muted">{{ $ticket->first_responded_at ? __('Répondue') : __('Échéance cible') }}</small>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">{{ __('Résolution') }}</span>
                            <span>{{ $ticket->resolved_at?->format('d/m H:i') ?: ($ticket->resolution_due_at?->format('d/m/Y H:i') ?? '—') }}</span>
                        </div>
                        <div class="progress mt-1" style="height:6px">
                            <div class="progress-bar bg-{{ $ticket->slaBadgeColor('resolution') }}" style="width: {{ $resolutionPercent ?? 0 }}%"></div>
                        </div>
                        <small class="text-muted">{{ $ticket->resolved_at ? __('Résolue') : __('Échéance cible') }}</small>
                    </div>

                    @if($ticket->sla_paused_at)
                        <span class="badge bg-warning text-dark">
                            {{ __('SLA en pause depuis :time', ['time' => $ticket->sla_paused_at->format('d/m H:i')]) }}
                        </span>
                    @endif
                    <div class="small text-muted mt-1">
                        {{ __('Temps en pause cumulé : :time', ['time' => \Modules\Helpdesk\Support\Duration::human($ticket->sla_paused_minutes)]) }}
                    </div>
                </div>
            </div>

            {{-- Satisfaction --}}
            @if($ticket->satisfaction_rating)
            <div class="card mb-3">
                <div class="card-header"><strong>{{ __('Satisfaction') }}</strong></div>
                <div class="card-body">
                    <div class="fs-5">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="ti ti-star{{ $i <= (int) $ticket->satisfaction_rating ? '-filled' : '' }}"></i>
                        @endfor
                        <span class="ms-2">{{ (int) $ticket->satisfaction_rating }} / 5</span>
                    </div>
                    @if($ticket->satisfaction_comment)
                        <p class="mb-0 text-muted small">{{ $ticket->satisfaction_comment }}</p>
                    @endif
                </div>
            </div>
            @endif

            @can('helpdesk-ticket-delete')
            <div class="card border-danger">
                <div class="card-body">
                    <form action="{{ route('helpdesk.tickets.destroy', $ticket) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer ce ticket ? La suppression est logique et l’historique reste consultable par les administrateurs.') }}')">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger w-100"><i class="ti ti-trash"></i> {{ __('Supprimer le ticket') }}</button>
                    </form>
                </div>
            </div>
            @endcan
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
@php
    $statusBadge = \Modules\Portal\Support\PortalLabels::ticket((string) $ticket->status);
    $priorityBadge = \Modules\Portal\Support\PortalLabels::priority((string) $ticket->priority);
@endphp
<section class="container-fluid">
    @include('portal::portal.partials.nav')
    @include('portal::portal.partials.flash')

    <div class="mb-3">
        <a href="{{ route('portal.tickets.index') }}" class="small text-muted"><i class="ti ti-arrow-left"></i> {{ __('Retour aux tickets') }}</a>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-1">
            <h4 class="mb-0"><i class="ti ti-ticket"></i> {{ $ticket->code }} · {{ $ticket->subject }}</h4>
            <div>
                <span class="badge badge-{{ $priorityBadge['color'] }}">{{ $priorityBadge['label'] }}</span>
                <span class="badge badge-{{ $statusBadge['color'] }}">{{ $statusBadge['label'] }}</span>
            </div>
        </div>
        <small class="text-muted">
            {{ $ticket->created_at?->format('d/m/Y H:i') }}
            @if ($ticket->category) · {{ $ticket->category->name }} @endif
        </small>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0">{{ __('Ma demande') }}</h5></div>
        <div class="card-body">
            {!! nl2br(e($ticket->description)) !!}
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0"><i class="ti ti-messages"></i> {{ __('Conversation') }}</h5></div>
        <div class="card-body">
            @forelse ($ticket->replies as $reply)
                <div class="border-bottom pb-3 mb-3">
                    <div class="d-flex justify-content-between">
                        <span class="badge badge-{{ $reply->authorBadge() }}">{{ $reply->authorName() }}</span>
                        <small class="text-muted">{{ $reply->created_at?->format('d/m/Y H:i') }}</small>
                    </div>
                    <div class="mt-2">{!! nl2br(e($reply->body)) !!}</div>
                </div>
            @empty
                <p class="text-muted mb-0">{{ __('Aucune réponse pour le moment.') }}</p>
            @endforelse
        </div>
    </div>

    @if ($ticket->status !== 'closed')
        <div class="card">
            <div class="card-header"><h5 class="mb-0"><i class="ti ti-reply"></i> {{ __('Répondre') }}</h5></div>
            <div class="card-body">
                <form method="POST" action="{{ route('portal.tickets.reply', $ticket->id) }}">
                    @csrf
                    <div class="form-group">
                        <textarea name="body" rows="5" maxlength="10000" class="form-control" required placeholder="{{ __('Votre message…') }}">{{ old('body') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-info"><i class="ti ti-send"></i> {{ __('Envoyer') }}</button>
                </form>
            </div>
        </div>
    @else
        <div class="alert alert-secondary">{{ __('Ce ticket est clôturé. Créez un nouveau ticket si vous avez besoin d’aide.') }}</div>
    @endif
</section>
@endsection

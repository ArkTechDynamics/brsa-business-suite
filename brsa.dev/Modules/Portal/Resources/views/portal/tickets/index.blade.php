@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    @include('portal::portal.partials.nav')
    @include('portal::portal.partials.flash')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-0"><i class="ti ti-headset"></i> {{ __('Support') }}</h4>
            <small class="text-muted">{{ __('Vos demandes d’assistance') }}</small>
        </div>
        @if ($available)
            <a class="btn btn-info btn-sm" href="{{ route('portal.tickets.create') }}">
                <i class="ti ti-plus"></i> {{ __('Nouveau ticket') }}
            </a>
        @endif
    </div>

    @if (! $available)
        <div class="alert alert-warning">
            <i class="ti ti-alert-triangle"></i> {{ __('Le module support n’est pas disponible pour le moment. Contactez BRSA par un autre canal.') }}
        </div>
    @else
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Code') }}</th>
                                <th>{{ __('Sujet') }}</th>
                                <th>{{ __('Catégorie') }}</th>
                                <th>{{ __('Priorité') }}</th>
                                <th>{{ __('Statut') }}</th>
                                <th>{{ __('Dernière réponse') }}</th>
                                <th class="text-right">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($tickets as $ticket)
                                @php
                                    $statusBadge = \Modules\Portal\Support\PortalLabels::ticket((string) $ticket->status);
                                    $priorityBadge = \Modules\Portal\Support\PortalLabels::priority((string) $ticket->priority);
                                @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $ticket->code }}</td>
                                    <td style="max-width: 320px">
                                        <div class="text-truncate">{{ $ticket->subject }}</div>
                                        <div class="small text-muted">{{ $ticket->created_at?->format('d/m/Y H:i') }}</div>
                                    </td>
                                    <td>{{ $ticket->category?->name ?: '—' }}</td>
                                    <td><span class="badge badge-{{ $priorityBadge['color'] }}">{{ $priorityBadge['label'] }}</span></td>
                                    <td><span class="badge badge-{{ $statusBadge['color'] }}">{{ $statusBadge['label'] }}</span></td>
                                    <td>{{ $ticket->last_reply_at?->format('d/m/Y H:i') ?: '—' }}</td>
                                    <td class="text-right">
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('portal.tickets.show', $ticket->id) }}">
                                            <i class="ti ti-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Aucun ticket pour le moment.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($tickets->hasPages())
                <div class="card-footer">{{ $tickets->links() }}</div>
            @endif
        </div>
    @endif
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-layout-kanban"></i> {{ __('Pipeline commercial') }}</h4>
            <small class="text-muted">{{ __('Glissez-déposez les opportunités entre les étapes') }}</small>
        </div>
        <div class="d-flex gap-2">
            @can('crm-opportunity-create')
            <a href="{{ route('crm.opportunities.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouvelle opportunité') }}</a>
            @endcan
            <a href="{{ route('crm.opportunities.index') }}" class="btn btn-light">{{ __('Liste des opportunités') }}</a>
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
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small mb-1">{{ __('Pipeline') }}</label>
                    <select name="pipeline" class="form-control form-control-sm" onchange="this.form.submit()">
                        @foreach($pipelines as $item)
                            <option value="{{ $item->id }}" @selected($pipeline && $pipeline->id === $item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-1">{{ __('Responsable') }}</label>
                    <select name="owner_id" class="form-control form-control-sm" onchange="this.form.submit()">
                        <option value="">{{ __('Tous') }}</option>
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}" @selected((int) request('owner_id') === (int) $owner->id)>{{ $owner->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-sm btn-secondary" type="submit"><i class="ti ti-filter"></i> {{ __('Filtrer') }}</button>
                </div>
            </form>
        </div>
    </div>

    @if(!$pipeline)
        <div class="alert alert-info">{{ __('Aucun pipeline actif. Créez-en un dans les paramètres CRM.') }}</div>
    @else
    <div class="d-flex overflow-auto pb-3" style="gap: 1rem;">
        @foreach($stages as $stage)
            @php($cards = $opportunities[$stage->id] ?? collect())
            <div class="kanban-column card bg-light border-0 flex-shrink-0" style="width: 300px;"
                 data-stage-id="{{ $stage->id }}" data-stage-type="{{ $stage->type }}">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
                    <div>
                        <span class="fw-semibold" style="border-left: 4px solid {{ $stage->color ?: '#0d6efd' }}; padding-left: 6px;">{{ $stage->name }}</span>
                        <span class="badge bg-secondary ms-1">{{ $cards->count() }}</span>
                    </div>
                    <small class="text-muted">{{ number_format((float) $cards->sum('amount_xof'), 0, ',', ' ') }}</small>
                </div>
                <div class="kanban-dropzone p-2" style="min-height: 160px;">
                    @foreach($cards as $opportunity)
                        <div class="card mb-2 kanban-card" draggable="true"
                             data-opportunity-id="{{ $opportunity->id }}"
                             data-move-url="{{ route('crm.pipeline.move', $opportunity) }}">
                            <div class="card-body p-2">
                                <div class="d-flex justify-content-between align-items-start">
                                    <a href="{{ route('crm.opportunities.show', $opportunity) }}" class="fw-semibold small">{{ $opportunity->name }}</a>
                                    <span class="badge bg-light text-dark">{{ (int) $opportunity->probability }} %</span>
                                </div>
                                <div class="small text-muted">{{ $opportunity->code }}</div>
                                <div class="d-flex justify-content-between small mt-1">
                                    <span class="fw-semibold">{{ number_format((float) $opportunity->amount_xof, 0, ',', ' ') }} FCFA</span>
                                </div>
                                <div class="small text-muted">
                                    {{ $opportunity->owner?->name ?? '—' }} · {{ $opportunity->created_at?->format('d/m/Y') }}
                                </div>
                                @can('crm-opportunity-edit')
                                <details class="mt-1">
                                    <summary class="small text-muted">{{ __('Déplacer') }}</summary>
                                    <form action="{{ route('crm.pipeline.move', $opportunity) }}" method="POST" class="d-flex mt-1">
                                        @csrf
                                        <select name="stage_id" class="form-control form-control-sm mr-1">
                                            @foreach($stages as $target)
                                                <option value="{{ $target->id }}" @selected($target->id === $opportunity->stage_id)>{{ $target->name }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-secondary"><i class="ti ti-arrow-right"></i></button>
                                    </form>
                                </details>
                                @endcan
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    @endif

    {{-- Modale motif de perte --}}
    <div class="modal fade" id="lost-reason-modal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form id="lost-reason-form" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Motif de perte') }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="lost-stage-id">
                    <div class="form-group">
                        <label class="form-label">{{ __('Motif') }} *</label>
                        <select id="lost-reason-select" class="form-control" required>
                            <option value="">— {{ __('Sélectionner') }} —</option>
                            @foreach($lostReasons as $reason)
                                <option value="{{ $reason->id }}">{{ $reason->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">{{ __('Note') }}</label>
                        <textarea id="lost-reason-notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('Annuler') }}</button>
                    <button type="submit" class="btn btn-danger">{{ __('Marquer perdue') }}</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    let draggedCard = null;

    document.querySelectorAll('.kanban-card').forEach(card => {
        card.addEventListener('dragstart', event => {
            event.dataTransfer.setData('text/plain', card.dataset.opportunityId);
            event.dataTransfer.effectAllowed = 'move';
            card.classList.add('opacity-50');
            draggedCard = card;
        });
        card.addEventListener('dragend', () => card.classList.remove('opacity-50'));
    });

    function moveCard(card, stageId, extra) {
        fetch(card.dataset.moveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify(Object.assign({ stage_id: stageId }, extra || {}))
        }).then(async response => {
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                alert(data.message || 'Déplacement impossible.');
                return;
            }
            window.location.reload();
        }).catch(() => alert('Erreur réseau.'));
    }

    document.querySelectorAll('.kanban-dropzone').forEach(zone => {
        zone.addEventListener('dragover', event => {
            event.preventDefault();
            zone.classList.add('bg-white');
        });
        zone.addEventListener('dragleave', () => zone.classList.remove('bg-white'));
        zone.addEventListener('drop', event => {
            event.preventDefault();
            zone.classList.remove('bg-white');
            if (!draggedCard) return;
            const column = zone.closest('.kanban-column');
            const stageId = column.dataset.stageId;
            if (column.dataset.stageType === 'lost') {
                document.getElementById('lost-stage-id').value = stageId;
                document.getElementById('lost-reason-form').dataset.cardId = draggedCard.dataset.opportunityId;
                $('#lost-reason-modal').modal('show');
                return;
            }
            moveCard(draggedCard, stageId);
        });
    });

    document.getElementById('lost-reason-form').addEventListener('submit', event => {
        event.preventDefault();
        const form = event.currentTarget;
        const card = document.querySelector('.kanban-card[data-opportunity-id="' + form.dataset.cardId + '"]');
        const stageId = document.getElementById('lost-stage-id').value;
        const reason = document.getElementById('lost-reason-select').value;
        const notes = document.getElementById('lost-reason-notes').value;
        if (!reason || !card) return;
        $('#lost-reason-modal').modal('hide');
        moveCard(card, stageId, { lost_reason_id: reason, notes: notes });
    });
})();
</script>
@endpush

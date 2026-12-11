@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-target"></i> {{ $opportunity->code }} · {{ $opportunity->name }}</h4>
            <div class="text-muted">
                {{ $opportunity->customer?->company_name ?: $opportunity->customer?->name ?: ($opportunity->lead?->name ?: __('Sans client')) }}
                · <span class="badge bg-{{ $opportunity->statusColor() }}">{{ $opportunity->statusLabel() }}</span>
                · {{ $opportunity->owner?->name }}
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @can('crm-opportunity-edit')
            <a href="{{ route('crm.opportunities.edit', $opportunity) }}" class="btn btn-outline-secondary"><i class="ti ti-edit"></i> {{ __('Modifier') }}</a>
            @endcan
            @can('crm-opportunity-delete')
            <form action="{{ route('crm.opportunities.destroy', $opportunity) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer cette opportunité ?') }}')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger"><i class="ti ti-trash"></i> {{ __('Supprimer') }}</button>
            </form>
            @endcan
            <a href="{{ route('crm.opportunities.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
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

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Détails de l\'opportunité') }}</strong></div>
                <div class="card-body row g-2 small">
                    <div class="col-md-4"><span class="text-muted">{{ __('Pipeline') }}</span><div class="fw-semibold">{{ $opportunity->pipeline?->name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Étape actuelle') }}</span><div class="fw-semibold">{{ $opportunity->stage?->name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Probabilité') }}</span><div class="fw-semibold">{{ (int) $opportunity->probability }} %</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Prospect lié') }}</span><div class="fw-semibold">{{ $opportunity->lead?->name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Client') }}</span><div class="fw-semibold">{{ $opportunity->customer?->company_name ?: $opportunity->customer?->name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Source') }}</span><div class="fw-semibold">{{ $opportunity->source?->name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Clôture prévue') }}</span><div class="fw-semibold">{{ $opportunity->expected_close_date?->format('d/m/Y') ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Prochaine activité') }}</span><div class="fw-semibold">{{ $opportunity->next_activity_at?->format('d/m/Y H:i') ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Motif de perte') }}</span><div class="fw-semibold">{{ $opportunity->lostReason?->name ?: '—' }}</div></div>
                    @if($opportunity->description)
                        <div class="col-12"><span class="text-muted">{{ __('Description') }}</span><div>{{ $opportunity->description }}</div></div>
                    @endif
                    <div class="col-12">
                        <span class="text-muted">{{ __('Documents liés') }}</span>
                        <div class="d-flex gap-2 flex-wrap mt-1">
                            @if($opportunity->quotation_id)
                                @can('quotes-edit')
                                    <a href="{{ route('quotations.edit', $opportunity->quotation_id) }}" class="btn btn-sm btn-outline-secondary">
                                        <i class="ti ti-file-invoice"></i> {{ __('Devis') }} {{ $opportunity->quotation?->reference_no }}
                                    </a>
                                @else
                                    <span class="badge bg-light text-dark">{{ __('Devis') }} {{ $opportunity->quotation?->reference_no }}</span>
                                @endcan
                            @else
                                @can('crm-opportunity-edit')
                                    <form action="{{ route('crm.opportunities.quotation', $opportunity) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-info" @disabled(!$opportunity->customer_id || !auth()->user()->can('quotes-add'))>
                                            <i class="ti ti-file-invoice"></i> {{ __('Créer un devis') }}
                                        </button>
                                    </form>
                                    @if(!$opportunity->customer_id)
                                        <small class="text-muted align-self-center">{{ __('Associez un client pour créer un devis.') }}</small>
                                    @endif
                                @endcan
                            @endif
                            @if($opportunity->sale_id)
                                <span class="badge bg-light text-dark"><i class="ti ti-receipt"></i> {{ __('Vente') }} #{{ $opportunity->sale_id }} {{ $opportunity->sale?->reference_no }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Situation financière') }}</strong></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Montant') }}</span><span class="fw-semibold">{{ number_format((float) $opportunity->amount, 4, ',', ' ') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Taux de change') }}</span><span class="fw-semibold">{{ (float) $opportunity->exchange_rate }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Montant XOF') }}</span><span class="fw-semibold">{{ number_format((float) $opportunity->amount_xof, 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Valeur pondérée') }}</span><span class="fw-semibold">{{ number_format($opportunity->weightedAmount(), 0, ',', ' ') }} FCFA</span></div>
                    <hr>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Gagnée le') }}</span><span>{{ $opportunity->won_at?->format('d/m/Y H:i') ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Perdue le') }}</span><span>{{ $opportunity->lost_at?->format('d/m/Y H:i') ?: '—' }}</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Changer d\'étape') }}</strong></div>
                <div class="card-body">
                    @can('crm-opportunity-edit')
                    <form action="{{ route('crm.pipeline.move', $opportunity) }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-12">
                            <select name="stage_id" class="form-control form-control-sm" required>
                                @foreach($stages as $stage)
                                    <option value="{{ $stage->id }}" @selected($stage->id === $opportunity->stage_id)>{{ $stage->name }} ({{ $stage->probability }} %)</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <select name="lost_reason_id" class="form-control form-control-sm">
                                <option value="">{{ __('Motif de perte (si étape perdue)') }}</option>
                                @foreach($lostReasons as $reason)
                                    <option value="{{ $reason->id }}">{{ $reason->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="{{ __('Note (optionnel)') }}">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-sm btn-info w-100"><i class="ti ti-arrow-right"></i> {{ __('Déplacer') }}</button>
                        </div>
                    </form>
                    @endcan
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Historique des étapes') }}</strong></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 align-middle">
                            <thead><tr>
                                <th>{{ __('Date') }}</th><th>{{ __('De') }}</th><th>{{ __('Vers') }}</th>
                                <th>{{ __('Durée') }}</th><th>{{ __('Par') }}</th><th>{{ __('Note') }}</th>
                            </tr></thead>
                            <tbody>
                            @forelse($opportunity->stageHistories as $history)
                                <tr>
                                    <td class="small">{{ $history->changed_at?->format('d/m/Y H:i') }}</td>
                                    <td class="small">{{ $history->fromStage?->name ?: '—' }}</td>
                                    <td class="small fw-semibold">{{ $history->toStage?->name ?: '#' . $history->to_stage_id }}</td>
                                    <td class="small">{{ $history->durationForHumans() }}</td>
                                    <td class="small">{{ $history->changedBy?->name ?: '—' }}</td>
                                    <td class="small text-muted">{{ $history->notes ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">{{ __('Aucun historique.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('crm::backend.partials.activity-panel', [
        'activities' => $opportunity->activities,
        'activityTypes' => $activityTypes,
        'users' => $users,
        'activityableType' => 'opportunity',
        'activityableId' => $opportunity->id,
    ])
</section>
@endsection

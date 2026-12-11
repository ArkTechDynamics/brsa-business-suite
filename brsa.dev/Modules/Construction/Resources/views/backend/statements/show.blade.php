@extends('backend.layout.main')

@section('content')
@php
    $status = $statement->status?->value;
    $site = $statement->site;
@endphp
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-receipt"></i> {{ $statement->code }}</h4>
            <div class="text-muted">
                <a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'statements']) }}">{{ $site->code }} · {{ $site->name }}</a>
                · {{ __('Situation n°') }} {{ $statement->statement_no }}
                · <span class="badge bg-{{ $statement->status?->color() ?? 'secondary' }}">{{ $statement->statusLabel() }}</span>
            </div>
        </div>
        <a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'statements']) }}" class="btn btn-light">{{ __('Retour au chantier') }}</a>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if($statement->rejection_reason)
        <div class="alert alert-danger"><strong>{{ __('Motif de rejet') }} :</strong> {{ $statement->rejection_reason }}</div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-body row g-2 small">
                    <div class="col-md-3"><span class="text-muted">{{ __('Période') }}</span><div class="fw-semibold">{{ $statement->period_start?->format('d/m/Y') }} → {{ $statement->period_end?->format('d/m/Y') }}</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Date situation') }}</span><div class="fw-semibold">{{ $statement->statement_date?->format('d/m/Y') ?: '—' }}</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Cumul antérieur') }}</span><div class="fw-semibold">{{ number_format((float) $statement->previous_cumulative_amount, 0, ',', ' ') }}</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Cumul actuel') }}</span><div class="fw-semibold">{{ number_format((float) $statement->cumulative_amount, 0, ',', ' ') }}</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Soumise le') }}</span><div class="fw-semibold">{{ $statement->submitted_at?->format('d/m/Y H:i') ?: '—' }}</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Approuvée le') }}</span><div class="fw-semibold">{{ $statement->approved_at?->format('d/m/Y H:i') ?: '—' }}</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Certifiée le') }}</span><div class="fw-semibold">{{ $statement->certified_at?->format('d/m/Y H:i') ?: '—' }}</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Certifiée par') }}</span><div class="fw-semibold">{{ $statement->certifiedBy?->name ?: '—' }}</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Facture liée') }}</span><div class="fw-semibold">{{ $statement->sale?->reference_no ?: '—' }}</div></div>
                    <div class="col-md-3"><span class="text-muted">{{ __('Créée par') }}</span><div class="fw-semibold">{{ $statement->creator?->name ?: '—' }}</div></div>
                    @if($statement->notes)
                    <div class="col-12"><span class="text-muted">{{ __('Notes') }}</span><div>{{ $statement->notes }}</div></div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Décompte') }}</strong></div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Travaux HT') }}</span><span class="fw-semibold">{{ number_format((float) $statement->current_amount, 0, ',', ' ') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Retenue de garantie') }}</span><span class="fw-semibold">- {{ number_format((float) $statement->retention_amount, 0, ',', ' ') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Récupération avance') }}</span><span class="fw-semibold">- {{ number_format((float) $statement->advance_deduction, 0, ',', ' ') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Autres déductions') }}</span><span class="fw-semibold">- {{ number_format((float) $statement->other_deductions, 0, ',', ' ') }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('TVA') }} ({{ number_format((float) $statement->vat_rate, 2, ',', ' ') }} %)</span><span class="fw-semibold">+ {{ number_format((float) $statement->vat_amount, 0, ',', ' ') }}</span></div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between"><span class="fw-semibold">{{ __('Net à payer') }}</span><span class="fw-bold">{{ number_format((float) $statement->total_due, 0, ',', ' ') }} FCFA</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Workflow') }}</strong></div>
        <div class="card-body d-flex flex-wrap gap-2 align-items-start">
            @if($status === 'draft')
                @can('construction-statement-create')
                <form action="{{ route('construction.statements.submit', $statement) }}" method="POST">@csrf
                    <button class="btn btn-sm btn-info"><i class="ti ti-send"></i> {{ __('Soumettre') }}</button>
                </form>
                <form action="{{ route('construction.statements.cancel', $statement) }}" method="POST" onsubmit="return confirm('{{ __('Annuler cette situation ?') }}')">@csrf
                    <button class="btn btn-sm btn-outline-danger">{{ __('Annuler') }}</button>
                </form>
                @endcan
            @elseif($status === 'submitted')
                @can('construction-statement-certify')
                <form action="{{ route('construction.statements.approve', $statement) }}" method="POST">@csrf
                    <button class="btn btn-sm btn-primary"><i class="ti ti-check"></i> {{ __('Approuver') }}</button>
                </form>
                @endcan
            @elseif($status === 'approved')
                @can('construction-statement-certify')
                <form action="{{ route('construction.statements.certify', $statement) }}" method="POST" onsubmit="return confirm('{{ __('Certifier verrouille les quantités. Continuer ?') }}')">@csrf
                    <button class="btn btn-sm btn-warning"><i class="ti ti-certificate"></i> {{ __('Certifier') }}</button>
                </form>
                @endcan
            @elseif($status === 'certified')
                @can('construction-statement-certify')
                <form action="{{ route('construction.statements.invoice', $statement) }}" method="POST" class="row g-2 align-items-end">@csrf
                    <div class="col-auto">
                        <label class="form-label small">{{ __('Rattacher à une vente') }}</label>
                        <select name="sale_id" class="form-control form-control-sm" required>
                            <option value="">{{ __('Sélectionner une vente…') }}</option>
                            @foreach($sales as $sale)
                                <option value="{{ $sale->id }}">{{ $sale->reference_no }} · {{ number_format((float) $sale->grand_total, 0, ',', ' ') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto"><button class="btn btn-sm btn-success"><i class="ti ti-receipt"></i> {{ __('Marquer facturée') }}</button></div>
                </form>
                @endcan
            @elseif($status === 'invoiced')
                <div class="text-muted">{{ __('Situation facturée. Encaissement à suivre dans SalePro (paiements).') }}</div>
            @elseif($status === 'rejected')
                @can('construction-statement-create')
                <form action="{{ route('construction.statements.cancel', $statement) }}" method="POST">@csrf
                    <button class="btn btn-sm btn-outline-danger">{{ __('Annuler la situation rejetée') }}</button>
                </form>
                @endcan
            @else
                <div class="text-muted">{{ __('Aucune action disponible pour ce statut.') }}</div>
            @endif

            @if(in_array($status, ['submitted', 'approved'], true))
                @can('construction-statement-certify')
                <form action="{{ route('construction.statements.reject', $statement) }}" method="POST" class="row g-2 align-items-end ms-auto">@csrf
                    <div class="col-auto"><input type="text" name="rejection_reason" required class="form-control form-control-sm" placeholder="{{ __('Motif du rejet') }}"></div>
                    <div class="col-auto"><button class="btn btn-sm btn-outline-danger">{{ __('Rejeter') }}</button></div>
                </form>
                @endcan
            @endif
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Lignes de la situation') }}</strong></div>
        <div class="card-body table-responsive">
            <table class="table table-sm align-middle">
                <thead><tr>
                    <th>{{ __('Désignation') }}</th><th>{{ __('Lot') }}</th><th>{{ __('Unité') }}</th>
                    <th class="text-end">{{ __('Qté antérieure') }}</th><th class="text-end">{{ __('Qté période') }}</th>
                    <th class="text-end">{{ __('Qté cumulée') }}</th><th class="text-end">{{ __('P.U.') }}</th>
                    <th class="text-end">{{ __('Montant période') }}</th><th class="text-end">{{ __('Montant cumulé') }}</th>
                </tr></thead>
                <tbody>
                @forelse($statement->lines as $line)
                    <tr>
                        <td>{{ $line->designation }}</td>
                        <td>{{ $line->lot?->code ?: '—' }}</td>
                        <td>{{ config('construction.units.' . $line->unit, $line->unit) }}</td>
                        <td class="text-end">{{ number_format((float) $line->quantity_previous, 3, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format((float) $line->quantity_current, 3, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format((float) $line->quantity_cumulative, 3, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format((float) $line->unit_price, 0, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format((float) $line->amount_current, 0, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format((float) $line->amount_cumulative, 0, ',', ' ') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-muted text-center">{{ __('Aucune ligne.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($status === 'draft')
        @can('construction-statement-create')
        <div class="card mb-5">
            <div class="card-header"><strong>{{ __('Modifier le brouillon') }}</strong></div>
            <div class="card-body">
                <form action="{{ route('construction.statements.update', $statement) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="row g-2 mb-3">
                        <div class="col-md-2"><label class="form-label small">{{ __('Début période') }}</label><input type="date" name="period_start" required class="form-control form-control-sm" value="{{ $statement->period_start?->format('Y-m-d') }}"></div>
                        <div class="col-md-2"><label class="form-label small">{{ __('Fin période') }}</label><input type="date" name="period_end" required class="form-control form-control-sm" value="{{ $statement->period_end?->format('Y-m-d') }}"></div>
                        <div class="col-md-2"><label class="form-label small">{{ __('Date situation') }}</label><input type="date" name="statement_date" class="form-control form-control-sm" value="{{ $statement->statement_date?->format('Y-m-d') }}"></div>
                        <div class="col-md-2"><label class="form-label small">{{ __('TVA (%)') }}</label><input type="number" step="0.01" min="0" max="100" name="vat_rate" class="form-control form-control-sm" value="{{ $statement->vat_rate }}"></div>
                        <div class="col-md-2"><label class="form-label small">{{ __('Autres déductions') }}</label><input type="number" step="0.01" min="0" name="other_deductions" class="form-control form-control-sm" value="{{ $statement->other_deductions }}"></div>
                        <div class="col-md-2"><label class="form-label small">{{ __('Notes') }}</label><input type="text" name="notes" class="form-control form-control-sm" value="{{ $statement->notes }}"></div>
                    </div>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>{{ __('Désignation') }}</th><th class="text-end">{{ __('Déjà certifié') }}</th><th style="min-width:140px">{{ __('Qté période') }}</th><th class="text-end">{{ __('P.U.') }}</th></tr></thead>
                            <tbody>
                            @foreach($statement->lines as $line)
                                <tr>
                                    <td>{{ $line->designation }}</td>
                                    <td class="text-end">{{ number_format((float) $line->quantity_previous, 3, ',', ' ') }}</td>
                                    <td>
                                        @if($line->price_schedule_item_id)
                                            <input type="number" step="0.001" min="0" name="items[{{ $line->price_schedule_item_id }}]" class="form-control form-control-sm" value="{{ $line->quantity_current }}">
                                        @else
                                            <span class="text-muted small">{{ __('Poste BPU supprimé') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">{{ number_format((float) $line->unit_price, 0, ',', ' ') }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <button class="btn btn-sm btn-info"><i class="ti ti-device-floppy"></i> {{ __('Recalculer et enregistrer') }}</button>
                </form>
            </div>
        </div>
        @endcan
    @endif
</section>
@endsection

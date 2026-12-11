@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-file-text"></i> {{ $lease->code }}</h4>
            <div class="text-muted">
                {{ $lease->unit?->property?->name }} · {{ $lease->unit?->name }}
                · {{ $lease->tenant?->displayName() }}
                · <span class="badge bg-{{ $lease->statusEnum()->color() }}">{{ $lease->statusLabel() }}</span>
            </div>
        </div>
        <div class="d-flex gap-2">
            @can('realestate-lease-edit')
            <a href="{{ route('realestate.leases.edit', $lease) }}" class="btn btn-outline-secondary"><i class="ti ti-edit"></i> {{ __('Modifier') }}</a>
            @endcan
            <a href="{{ route('realestate.leases.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
        </div>
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Conditions du bail') }}</strong></div>
                <div class="card-body row g-2 small">
                    <div class="col-md-4"><span class="text-muted">{{ __('Propriétaire') }}</span><div class="fw-semibold">{{ $lease->owner?->displayName() ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Locataire') }}</span><div class="fw-semibold">{{ $lease->tenant?->displayName() ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Mandat') }}</span><div class="fw-semibold">{{ $lease->mandate?->code ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Type') }}</span><div class="fw-semibold">{{ $lease->typeLabel() }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Début') }}</span><div class="fw-semibold">{{ $lease->start_date?->format('d/m/Y') }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Fin') }}</span><div class="fw-semibold">{{ $lease->end_date?->format('d/m/Y') }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Jour de paiement') }}</span><div class="fw-semibold">{{ $lease->payment_day }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Préavis') }}</span><div class="fw-semibold">{{ $lease->notice_period_days }} {{ __('jours') }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Indexation') }}</span><div class="fw-semibold">{{ $lease->indexation_rate !== null ? rtrim(rtrim(number_format((float) $lease->indexation_rate * 100, 2, ',', ' '), '0'), ',') . ' %' : '—' }}</div></div>
                    @if($lease->termination_date)
                    <div class="col-md-4"><span class="text-muted">{{ __('Résiliation') }}</span><div class="fw-semibold">{{ $lease->termination_date->format('d/m/Y') }}</div></div>
                    <div class="col-md-8"><span class="text-muted">{{ __('Motif') }}</span><div>{{ $lease->termination_reason ?: '—' }}</div></div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Situation financière') }}</strong></div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Loyer mensuel') }}</span><span class="fw-semibold">{{ number_format((float) $lease->rent_amount, 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Charges') }}</span><span class="fw-semibold">{{ number_format((float) $lease->charges_amount, 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Dépôt de garantie') }}</span><span class="fw-semibold">{{ number_format((float) $lease->deposit_amount, 0, ',', ' ') }} FCFA</span></div>
                    <hr>
                    <div class="d-flex justify-content-between"><span class="fw-semibold">{{ __('Total mensuel') }}</span><span class="fw-bold">{{ number_format($lease->monthlyTotal(), 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Facturé') }}</span><span>{{ number_format((float) $lease->invoices->sum('total_amount'), 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Encaissé') }}</span><span>{{ number_format((float) $lease->invoices->sum('paid_amount'), 0, ',', ' ') }} FCFA</span></div>
                </div>
            </div>
        </div>
    </div>

    @canany(['realestate-lease-edit', 'realestate-lease-terminate'])
    <div class="card mb-3">
        <div class="card-header"><strong>{{ __('Gestion du bail') }}</strong></div>
        <div class="card-body row g-3">
            @can('realestate-lease-edit')
            @if($lease->status === 'draft')
            <div class="col-md-4">
                <form action="{{ route('realestate.leases.activate', $lease) }}" method="POST">
                    @csrf
                    <button class="btn btn-success w-100"><i class="ti ti-check"></i> {{ __('Activer le bail') }}</button>
                </form>
                <small class="text-muted">{{ __('Contrôle : lot libre, locataire autorisé, échéancier généré.') }}</small>
            </div>
            @endif
            @if(in_array($lease->status, ['active', 'renewal_due'], true))
            <div class="col-md-4">
                <form action="{{ route('realestate.leases.schedule', $lease) }}" method="POST">
                    @csrf
                    <button class="btn btn-outline-primary w-100"><i class="ti ti-calendar-plus"></i> {{ __('Compléter l\'échéancier') }}</button>
                </form>
            </div>
            <div class="col-md-4">
                <form action="{{ route('realestate.leases.renew', $lease) }}" method="POST" class="row g-1">
                    @csrf
                    <div class="col-6"><input type="date" name="end_date" class="form-control form-control-sm" value="{{ $lease->end_date?->copy()->addYear()->format('Y-m-d') }}" required></div>
                    <div class="col-6"><input type="number" step="0.01" min="0" name="rent_amount" class="form-control form-control-sm" value="{{ (float) $lease->rent_amount }}" placeholder="{{ __('Nouveau loyer') }}"></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-success w-100">{{ __('Renouveler') }}</button></div>
                </form>
            </div>
            @endif
            @endcan
            @can('realestate-lease-terminate')
            @if(!in_array($lease->status, ['terminated', 'cancelled', 'expired'], true))
            <div class="col-md-4">
                <form action="{{ route('realestate.leases.terminate', $lease) }}" method="POST" class="row g-1" onsubmit="return confirm('{{ __('Résilier ce bail ?') }}')">
                    @csrf
                    <div class="col-12"><input type="date" name="termination_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required></div>
                    <div class="col-12"><input type="text" name="termination_reason" class="form-control form-control-sm" placeholder="{{ __('Motif de résiliation') }}"></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-danger w-100">{{ __('Résilier le bail') }}</button></div>
                </form>
            </div>
            @endif
            @endcan
        </div>
    </div>
    @endcanany

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>{{ __('Échéancier') }}</strong>
            <span class="text-muted small">{{ $lease->schedules->count() }} {{ __('échéance(s)') }}</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>{{ __('Période') }}</th><th>{{ __('Échéance') }}</th><th class="text-end">{{ __('Loyer') }}</th><th class="text-end">{{ __('Charges') }}</th><th class="text-end">{{ __('Taxe') }}</th><th class="text-end">{{ __('Total') }}</th><th>{{ __('Statut') }}</th><th>{{ __('Facture') }}</th></tr></thead>
                    <tbody>
                    @forelse($lease->schedules as $schedule)
                        <tr>
                            <td>{{ $schedule->period_start?->format('d/m/Y') }} → {{ $schedule->period_end?->format('d/m/Y') }}</td>
                            <td>{{ $schedule->due_date?->format('d/m/Y') }}</td>
                            <td class="text-end">{{ number_format((float) $schedule->rent_amount, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format((float) $schedule->charges_amount, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format((float) $schedule->tax_amount, 0, ',', ' ') }}</td>
                            <td class="text-end fw-semibold">{{ number_format((float) $schedule->total_amount, 0, ',', ' ') }}</td>
                            <td><span class="badge bg-{{ $schedule->statusEnum()->color() }}">{{ $schedule->statusLabel() }}</span></td>
                            <td>
                                @if($schedule->rentInvoice)
                                    <a href="{{ route('realestate.rents.show', $schedule->rentInvoice) }}">{{ $schedule->rentInvoice->code }}</a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-3">{{ __('Aucune échéance. Activez le bail pour générer l\'échéancier.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><strong>{{ __('États des lieux') }}</strong></div>
        <div class="card-body">
            <table class="table table-sm align-middle">
                <thead><tr><th>{{ __('Type') }}</th><th>{{ __('Date') }}</th><th>{{ __('Inspecteur') }}</th><th class="text-end">{{ __('Retenue dépôt') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                <tbody>
                @forelse($lease->inspections as $inspection)
                    <tr>
                        <td><a href="{{ route('realestate.inspections.show', $inspection) }}">{{ $inspection->typeLabel() }}</a></td>
                        <td>{{ $inspection->inspection_date?->format('d/m/Y') }}</td>
                        <td>{{ $inspection->inspector?->name ?: '—' }}</td>
                        <td class="text-end">{{ number_format((float) $inspection->deposit_deduction_amount, 0, ',', ' ') }}</td>
                        <td><span class="badge bg-{{ $inspection->statusEnum()->color() }}">{{ $inspection->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted text-center">{{ __('Aucun état des lieux.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
            @can('realestate-inspection-manage')
            <a href="{{ route('realestate.inspections.create', ['lease_id' => $lease->id]) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-plus"></i> {{ __('Nouvel état des lieux') }}</a>
            @endcan
        </div>
    </div>
</section>
@endsection

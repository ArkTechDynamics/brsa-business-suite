@extends('backend.layout.main')

@section('content')
@php($badge = \Modules\Portal\Support\PortalLabels::transit((string) $dossier->status))
<section class="container-fluid">
    @include('portal::portal.partials.nav')
    @include('portal::portal.partials.flash')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <a href="{{ route('portal.transit.index') }}" class="small text-muted"><i class="ti ti-arrow-left"></i> {{ __('Retour aux dossiers') }}</a>
            <h4 class="mb-0 mt-1"><i class="ti ti-ship"></i> {{ $dossier->reference_no }}</h4>
            <span class="badge badge-{{ $badge['color'] }}">{{ $badge['label'] }}</span>
        </div>
        @if ($dossier->sale)
            <a class="btn btn-sm btn-outline-primary" href="{{ route('portal.invoices.index') }}">
                <i class="ti ti-file-invoice"></i> {{ __('Facture liée : :ref', ['ref' => $dossier->sale->reference_no]) }}
            </a>
        @endif
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-info-circle"></i> {{ __('Informations du dossier') }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-2"><span class="text-muted">{{ __('Type') }} :</span> {{ config('transit.dossier_types.' . $dossier->type, $dossier->type) }}</div>
                        <div class="col-md-6 mb-2"><span class="text-muted">{{ __('Régime') }} :</span> {{ $dossier->regime ?: '—' }}</div>
                        <div class="col-md-6 mb-2"><span class="text-muted">{{ __('Mode de transport') }} :</span> {{ $dossier->transport_mode ?: '—' }}</div>
                        <div class="col-md-6 mb-2"><span class="text-muted">{{ __('N° BL') }} :</span> {{ $dossier->bl_number ?: '—' }}</div>
                        <div class="col-md-6 mb-2"><span class="text-muted">{{ __('Navire') }} :</span> {{ $dossier->vessel_name ?: '—' }}</div>
                        <div class="col-md-6 mb-2"><span class="text-muted">{{ __('Port de destination') }} :</span> {{ $dossier->port_destination ?: '—' }}</div>
                        <div class="col-md-6 mb-2"><span class="text-muted">{{ __('Date d’arrivée') }} :</span> {{ $dossier->arrival_date?->format('d/m/Y') ?: '—' }}</div>
                        <div class="col-md-6 mb-2"><span class="text-muted">{{ __('Dédouanement prévu') }} :</span> {{ $dossier->expected_clearance_date?->format('d/m/Y') ?: '—' }}</div>
                        <div class="col-12 mt-3">
                            <div class="progress" style="height: 10px">
                                <div class="progress-bar" style="width: {{ (int) $dossier->progress }}%"></div>
                            </div>
                            <small class="text-muted">{{ __('Avancement : :pct %', ['pct' => (int) $dossier->progress]) }}</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-wallet"></i> {{ __('Frais et montants') }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-2"><div class="small text-muted">{{ __('Frais estimés') }}</div><div class="fw-semibold">@include('portal::portal.partials.money', ['amount' => $dossier->estimated_charges_amount])</div></div>
                        <div class="col-md-4 mb-2"><div class="small text-muted">{{ __('Droits de douane') }}</div><div class="fw-semibold">@include('portal::portal.partials.money', ['amount' => $dossier->duties_amount])</div></div>
                        <div class="col-md-4 mb-2"><div class="small text-muted">{{ __('Taxes') }}</div><div class="fw-semibold">@include('portal::portal.partials.money', ['amount' => $dossier->taxes_amount])</div></div>
                        <div class="col-md-4 mb-2"><div class="small text-muted">{{ __('Frais dossier') }}</div><div class="fw-semibold">@include('portal::portal.partials.money', ['amount' => $dossier->fees_amount])</div></div>
                        <div class="col-md-4 mb-2"><div class="small text-muted">{{ __('Débours réels') }}</div><div class="fw-semibold">@include('portal::portal.partials.money', ['amount' => $dossier->totalCosts()])</div></div>
                        <div class="col-md-4 mb-2"><div class="small text-muted">{{ __('Valeur déclarée') }}</div><div class="fw-semibold">@include('portal::portal.partials.money', ['amount' => $dossier->declared_value])</div></div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-box"></i> {{ __('Conteneurs') }}</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead><tr><th>{{ __('N° conteneur') }}</th><th>{{ __('Taille') }}</th><th>{{ __('Plomb') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                            <tbody>
                                @forelse ($dossier->containers as $container)
                                    <tr>
                                        <td>{{ $container->container_no }}</td>
                                        <td>{{ $container->size ?: '—' }}</td>
                                        <td>{{ $container->seal_no ?: '—' }}</td>
                                        <td><span class="badge badge-secondary">{{ $container->status }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">{{ __('Aucun conteneur enregistré.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-file-description"></i> {{ __('Déclarations') }}</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead><tr><th>{{ __('N° déclaration') }}</th><th>{{ __('Bureau') }}</th><th>{{ __('Quittance') }}</th><th class="text-right">{{ __('Droits + taxes') }}</th></tr></thead>
                            <tbody>
                                @forelse ($dossier->declarations as $declaration)
                                    <tr>
                                        <td>{{ $declaration->declaration_no ?: '—' }}</td>
                                        <td>{{ $declaration->customs_office ?: '—' }}</td>
                                        <td>{{ $declaration->quittance_no ?: '—' }}</td>
                                        <td class="text-right">@include('portal::portal.partials.money', ['amount' => (float) $declaration->duties + (float) $declaration->taxes])</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">{{ __('Aucune déclaration enregistrée.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-history"></i> {{ __('Historique') }}</h5></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        @forelse ($dossier->activities->take(20) as $activity)
                            <li class="border-bottom pb-2 mb-2">
                                <div class="fw-semibold">{{ $activity->description ?: $activity->action }}</div>
                                <div class="small text-muted">
                                    {{ $activity->created_at?->format('d/m/Y H:i') }}
                                    @if ($activity->user) · {{ $activity->user->name }} @endif
                                </div>
                            </li>
                        @empty
                            <li class="text-muted">{{ __('Aucune activité enregistrée.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-folder"></i> {{ __('Documents') }}</h5></div>
                <div class="card-body">
                    @forelse ($documents as $document)
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                            <div>
                                <div class="fw-semibold">{{ $document->title }}</div>
                                <div class="small text-muted">{{ $document->original_name }} · {{ $document->humanSize() }}</div>
                            </div>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('portal.documents.download', $document->id) }}">
                                <i class="ti ti-download"></i>
                            </a>
                        </div>
                    @empty
                        <p class="text-muted mb-0">{{ __('Aucun document partagé pour ce dossier.') }}</p>
                    @endforelse
                </div>
            </div>

            @if ($dossier->sale)
                @php($due = max(0, (float) $dossier->sale->grand_total - (float) ($dossier->sale->paid_amount ?? 0)))
                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="ti ti-file-invoice"></i> {{ __('Facture liée') }}</h5></div>
                    <div class="card-body">
                        <div class="fw-semibold">{{ $dossier->sale->reference_no }}</div>
                        <div class="small text-muted">{{ $dossier->sale->created_at?->format('d/m/Y') }}</div>
                        <div class="d-flex justify-content-between mt-2">
                            <span>{{ __('Total') }}</span>
                            <span>@include('portal::portal.partials.money', ['amount' => $dossier->sale->grand_total])</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>{{ __('Reste dû') }}</span>
                            <span class="fw-semibold">@include('portal::portal.partials.money', ['amount' => $due])</span>
                        </div>
                        <div class="mt-3">
                            @include('portal::portal.partials.payment-actions', [
                                'saleId' => $dossier->sale->id,
                                'amount' => $due,
                                'waveConfigured' => $waveConfigured ?? false,
                                'orangeConfigured' => $orangeConfigured ?? false,
                            ])
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

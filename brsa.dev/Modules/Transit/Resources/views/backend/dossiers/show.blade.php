@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-ship"></i> {{ $dossier->reference_no }}</h4>
            <div class="text-muted">
                {{ $dossier->customer?->company_name ?: $dossier->customer?->name ?: __('Sans client') }}
                · {{ config('transit.dossier_types.' . $dossier->type, $dossier->type) }}
                · <span class="badge bg-secondary">{{ $dossier->statusLabel() }}</span>
                @if($dossier->daysOpen() !== null)
                    · {{ __(':n jours ouverts', ['n' => $dossier->daysOpen()]) }}
                @endif
            </div>
        </div>
        <div class="d-flex gap-2">
            @can('transit-dossiers-edit')
            <a href="{{ route('transit.dossiers.edit', $dossier) }}" class="btn btn-outline-secondary"><i class="ti ti-edit"></i> {{ __('Modifier') }}</a>
            @endcan
            <a href="{{ route('transit.dossiers.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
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
                <div class="card-header"><strong>{{ __('Informations du dossier') }}</strong></div>
                <div class="card-body row g-2 small">
                    <div class="col-md-4"><span class="text-muted">{{ __('BL / LTA') }}</span><div class="fw-semibold">{{ $dossier->bl_number ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Régime') }}</span><div class="fw-semibold">{{ $dossier->regime ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Conteneurs') }}</span><div class="fw-semibold">{{ $dossier->containers->count() }} / {{ (int) $dossier->container_count }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Mode de transport') }}</span><div class="fw-semibold">{{ config('transit.transport_modes.' . $dossier->transport_mode, $dossier->transport_mode) }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Navire / vol') }}</span><div class="fw-semibold">{{ $dossier->vessel_name ?: '—' }} {{ $dossier->voyage_no ? '(' . $dossier->voyage_no . ')' : '' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Armateur') }}</span><div class="fw-semibold">{{ $dossier->carrier_name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Port origine') }}</span><div class="fw-semibold">{{ $dossier->port_origin ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Port destination') }}</span><div class="fw-semibold">{{ $dossier->port_destination ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Arrivée') }}</span><div class="fw-semibold">{{ $dossier->arrival_date?->format('d/m/Y') ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Opérateur') }}</span><div class="fw-semibold">{{ $dossier->assignee?->name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Projet lié') }}</span><div class="fw-semibold">{{ $dossier->project?->title ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Facture liée') }}</span><div class="fw-semibold">{{ $dossier->sale?->reference_no ?: '—' }}</div></div>
                    @if($dossier->goods_description)
                    <div class="col-12"><span class="text-muted">{{ __('Marchandises') }}</span><div>{{ $dossier->goods_description }}</div></div>
                    @endif
                    @if($dossier->notes)
                    <div class="col-12"><span class="text-muted">{{ __('Notes') }}</span><div>{{ $dossier->notes }}</div></div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Situation financière') }}</strong></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Valeur déclarée') }}</span><span class="fw-semibold">{{ number_format((float) $dossier->declared_value, 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Droits de douane') }}</span><span class="fw-semibold">{{ number_format((float) $dossier->duties_amount, 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Taxes') }}</span><span class="fw-semibold">{{ number_format((float) $dossier->taxes_amount, 0, ',', ' ') }} FCFA</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Honoraires') }}</span><span class="fw-semibold">{{ number_format((float) $dossier->fees_amount, 0, ',', ' ') }} FCFA</span></div>
                    <hr>
                    <div class="d-flex justify-content-between"><span class="fw-semibold">{{ __('Total frais du dossier') }}</span><span class="fw-bold">{{ number_format($dossier->totalCosts(), 0, ',', ' ') }} FCFA</span></div>
                    <div class="mt-2">
                        <div class="progress" style="height:10px">
                            <div class="progress-bar" style="width: {{ (int) $dossier->progress }}%"></div>
                        </div>
                        <small class="text-muted">{{ __('Avancement') }} : {{ (int) $dossier->progress }} %</small>
                    </div>

                    @can('transit-dossiers-edit')
                    <hr>
                    <form action="{{ route('transit.dossiers.status', $dossier) }}" method="POST" class="row g-2">
                        @csrf @method('PATCH')
                        <div class="col-12">
                            <label class="form-label">{{ __('Changer le statut') }}</label>
                            <select name="status" class="form-control form-control-sm">
                                @foreach($statuses as $key => $label)
                                    <option value="{{ $key }}" @selected($dossier->status === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12"><input type="text" name="reason" class="form-control form-control-sm" placeholder="{{ __('Motif (obligatoire pour bloqué/annulé)') }}"></div>
                        <div class="col-12"><button class="btn btn-sm btn-info w-100">{{ __('Mettre à jour le statut') }}</button></div>
                    </form>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Conteneurs --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Conteneurs') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>{{ __('N°') }}</th><th>{{ __('Taille') }}</th><th>{{ __('Plomb') }}</th><th>{{ __('Poids') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse($dossier->containers as $container)
                            <tr>
                                <td class="fw-semibold">{{ $container->container_no }}</td>
                                <td>{{ $container->size ?: '—' }}</td>
                                <td>{{ $container->seal_no ?: '—' }}</td>
                                <td>{{ $container->weight ? number_format((float) $container->weight, 2, ',', ' ') : '—' }}</td>
                                <td class="text-end">
                                    @can('transit-dossiers-edit')
                                    <form action="{{ route('transit.dossiers.containers.destroy', [$dossier, $container]) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer ce conteneur ?') }}')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                                    </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center">{{ __('Aucun conteneur enregistré.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>

                    @can('transit-dossiers-edit')
                    <form action="{{ route('transit.dossiers.containers.store', $dossier) }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-5"><input type="text" name="container_no" required class="form-control form-control-sm" placeholder="{{ __('N° conteneur') }}"></div>
                        <div class="col-md-2"><input type="text" name="size" class="form-control form-control-sm" placeholder="{{ __('Taille') }}"></div>
                        <div class="col-md-3"><input type="text" name="seal_no" class="form-control form-control-sm" placeholder="{{ __('Plomb') }}"></div>
                        <div class="col-md-2"><button class="btn btn-sm btn-info w-100"><i class="ti ti-plus"></i></button></div>
                    </form>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Déclarations --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Déclarations en douane') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>{{ __('N° déclaration') }}</th><th>{{ __('Bureau') }}</th><th>{{ __('Droits') }}</th><th>{{ __('Taxes') }}</th><th>{{ __('Quittance') }}</th></tr></thead>
                        <tbody>
                        @forelse($dossier->declarations as $declaration)
                            <tr>
                                <td class="fw-semibold">{{ $declaration->declaration_no ?: '#' . $declaration->id }}</td>
                                <td>{{ $declaration->customs_office ?: '—' }}</td>
                                <td>{{ number_format((float) $declaration->duties, 0, ',', ' ') }}</td>
                                <td>{{ number_format((float) $declaration->taxes, 0, ',', ' ') }}</td>
                                <td>{{ $declaration->quittance_no ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center">{{ __('Aucune déclaration enregistrée.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>

                    @foreach($dossier->declarations as $declaration)
                        @if($declaration->liquidationLines->isNotEmpty())
                        <div class="border rounded p-2 mb-2">
                            <div class="d-flex justify-content-between small fw-semibold mb-1">
                                <span>{{ __('Liquidation') }} #{{ $declaration->id }}</span>
                                <span>{{ number_format($declaration->liquidationLines->sum('amount'), 0, ',', ' ') }} FCFA</span>
                            </div>
                            <table class="table table-sm mb-0">
                                <tbody>
                                @foreach($declaration->liquidationLines as $line)
                                    <tr>
                                        <td>{{ $line->label }}</td>
                                        <td class="text-muted small">{{ $line->chargeType?->code }}</td>
                                        <td class="text-end">{{ number_format((float) $line->amount, 0, ',', ' ') }}</td>
                                        <td class="text-end">
                                            @can('transit-dossiers-edit')
                                            <form action="{{ route('transit.dossiers.lines.destroy', [$dossier, $line]) }}" method="POST">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0 px-1"><i class="ti ti-x"></i></button></form>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        @endif

                        @can('transit-dossiers-edit')
                        <form action="{{ route('transit.dossiers.declarations.lines.store', [$dossier, $declaration]) }}" method="POST" class="row g-1 mb-3">
                            @csrf
                            <div class="col-md-3">
                                <select name="charge_type_id" class="form-control form-control-sm">
                                    <option value="">{{ __('Type de frais') }}</option>
                                    @foreach($chargeTypes as $chargeType)
                                        <option value="{{ $chargeType->id }}">{{ $chargeType->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2"><input type="number" step="0.01" name="base_amount" class="form-control form-control-sm" placeholder="{{ __('Base') }}"></div>
                            <div class="col-md-2"><input type="number" step="0.01" name="rate" class="form-control form-control-sm" placeholder="{{ __('Taux %') }}"></div>
                            <div class="col-md-3"><input type="number" step="0.01" min="0" name="amount" required class="form-control form-control-sm" placeholder="{{ __('Montant') }}"></div>
                            <div class="col-md-2"><button class="btn btn-sm btn-outline-info w-100"><i class="ti ti-plus"></i></button></div>
                        </form>
                        @endcan
                    @endforeach

                    @can('transit-dossiers-edit')
                    <form action="{{ route('transit.dossiers.declarations.store', $dossier) }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-4"><input type="text" name="declaration_no" class="form-control form-control-sm" placeholder="{{ __('N° déclaration') }}"></div>
                        <div class="col-md-4"><input type="text" name="customs_office" class="form-control form-control-sm" placeholder="{{ __('Bureau de douane') }}"></div>
                        <div class="col-md-2"><input type="number" step="0.01" name="duties" class="form-control form-control-sm" placeholder="{{ __('Droits') }}"></div>
                        <div class="col-md-2"><input type="number" step="0.01" name="taxes" class="form-control form-control-sm" placeholder="{{ __('Taxes') }}"></div>
                        <div class="col-md-4"><input type="text" name="quittance_no" class="form-control form-control-sm" placeholder="{{ __('N° quittance') }}"></div>
                        <div class="col-md-4"><input type="date" name="liquidation_date" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><button class="btn btn-sm btn-info w-100"><i class="ti ti-plus"></i> {{ __('Ajouter') }}</button></div>
                    </form>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Documents --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Documents du dossier') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-3">
                        @forelse($dossier->documents as $document)
                            <li class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                                <div class="text-truncate">
                                    <i class="ti ti-file"></i>
                                    <a href="{{ route('transit.dossiers.documents.download', [$dossier, $document]) }}">{{ $document->name }}</a>
                                    <span class="badge bg-light text-dark">{{ $document->typeLabel() }}</span>
                                    <small class="text-muted d-block">{{ $document->uploader?->name }} · {{ $document->created_at?->format('d/m/Y H:i') }}</small>
                                </div>
                                @can('transit-dossiers-edit')
                                <form action="{{ route('transit.dossiers.documents.destroy', [$dossier, $document]) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer ce document ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </li>
                        @empty
                            <li class="text-muted text-center py-2">{{ __('Aucun document.') }}</li>
                        @endforelse
                    </ul>

                    @can('transit-dossiers-edit')
                    <form action="{{ route('transit.dossiers.documents.store', $dossier) }}" method="POST" enctype="multipart/form-data" class="row g-2">
                        @csrf
                        <div class="col-md-4">
                            <select name="type" class="form-control form-control-sm" required>
                                @foreach($documentTypes as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6"><input type="file" name="document" required class="form-control form-control-sm"></div>
                        <div class="col-md-2"><button class="btn btn-sm btn-info w-100"><i class="ti ti-upload"></i></button></div>
                    </form>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Coûts --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Débours et frais') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>{{ __('Libellé') }}</th><th>{{ __('Type') }}</th><th>{{ __('Fournisseur') }}</th><th class="text-end">{{ __('Montant') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse($dossier->costs as $cost)
                            <tr>
                                <td class="fw-semibold">{{ $cost->label }}</td>
                                <td><span class="badge bg-light text-dark">{{ $costTypes[$cost->type] ?? $cost->type }}</span></td>
                                <td>{{ $cost->supplier?->name ?: '—' }}</td>
                                <td class="text-end">{{ number_format((float) $cost->amount, 0, ',', ' ') }} FCFA</td>
                                <td class="text-end">
                                    @can('transit-dossiers-edit')
                                    <form action="{{ route('transit.dossiers.costs.destroy', [$dossier, $cost]) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer ce frais ?') }}')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                                    </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center">{{ __('Aucun frais enregistré.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>

                    @can('transit-dossiers-edit')
                    <form action="{{ route('transit.dossiers.costs.store', $dossier) }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-4"><input type="text" name="label" required class="form-control form-control-sm" placeholder="{{ __('Libellé') }}"></div>
                        <div class="col-md-3">
                            <select name="type" class="form-control form-control-sm">
                                @foreach($costTypes as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-3"><input type="number" step="0.01" min="0" name="amount" required class="form-control form-control-sm" placeholder="{{ __('Montant') }}"></div>
                        <div class="col-md-2"><button class="btn btn-sm btn-info w-100"><i class="ti ti-plus"></i></button></div>
                    </form>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Parties prenantes --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Parties prenantes') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-3">
                        @forelse($dossier->parties as $party)
                            <li class="border-bottom py-2 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="badge bg-light text-dark">{{ $party->roleLabel() }}</span>
                                    <strong>{{ $party->name }}</strong>
                                    <div class="small text-muted">{{ $party->phone }} {{ $party->email ? '· ' . $party->email : '' }} {{ $party->city ? '· ' . $party->city : '' }}</div>
                                </div>
                                @can('transit-dossiers-edit')
                                <form action="{{ route('transit.dossiers.parties.destroy', [$dossier, $party]) }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </li>
                        @empty
                            <li class="text-muted text-center py-2">{{ __('Aucune partie enregistrée.') }}</li>
                        @endforelse
                    </ul>

                    @can('transit-dossiers-edit')
                    <form action="{{ route('transit.dossiers.parties.store', $dossier) }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-4">
                            <select name="party_role" class="form-control form-control-sm">
                                @foreach($partyRoles as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-5"><input type="text" name="name" required class="form-control form-control-sm" placeholder="{{ __('Nom') }}"></div>
                        <div class="col-md-3"><button class="btn btn-sm btn-info w-100"><i class="ti ti-plus"></i></button></div>
                        <div class="col-md-4"><input type="text" name="phone" class="form-control form-control-sm" placeholder="{{ __('Téléphone') }}"></div>
                        <div class="col-md-4"><input type="email" name="email" class="form-control form-control-sm" placeholder="{{ __('E-mail') }}"></div>
                        <div class="col-md-4"><input type="text" name="city" class="form-control form-control-sm" placeholder="{{ __('Ville') }}"></div>
                    </form>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Historique --}}
        <div class="col-12">
            <div class="card">
                <div class="card-header"><strong>{{ __('Historique du dossier') }}</strong></div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        @forelse($dossier->activities as $activity)
                            <li class="border-bottom py-2 small">
                                <span class="text-muted">{{ $activity->created_at?->format('d/m/Y H:i') }}</span>
                                · <strong>{{ $activity->user?->name ?: __('Système') }}</strong>
                                · {{ $activity->description ?: $activity->action }}
                            </li>
                        @empty
                            <li class="text-muted text-center py-2">{{ __('Aucune activité enregistrée.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

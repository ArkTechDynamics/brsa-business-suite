@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-users"></i> {{ $owner->code }}</h4>
            <div class="text-muted">
                {{ $owner->displayName() }}
                · <span class="badge bg-{{ $owner->status === 'active' ? 'success' : 'secondary' }}">{{ $owner->statusLabel() }}</span>
            </div>
        </div>
        <div class="d-flex gap-2">
            @can('realestate-owner-manage')
            <a href="{{ route('realestate.owners.edit', $owner) }}" class="btn btn-outline-secondary"><i class="ti ti-edit"></i> {{ __('Modifier') }}</a>
            @endcan
            <a href="{{ route('realestate.owners.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
        </div>
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Fiche propriétaire') }}</strong></div>
                <div class="card-body row g-2 small">
                    <div class="col-md-4"><span class="text-muted">{{ __('Type') }}</span><div class="fw-semibold">{{ config('realestate.owner_types.' . $owner->owner_type, $owner->owner_type) }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Téléphone') }}</span><div class="fw-semibold">{{ $owner->phone }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('E-mail') }}</span><div class="fw-semibold">{{ $owner->email ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Ville') }}</span><div class="fw-semibold">{{ $owner->city ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('Compte client') }}</span><div class="fw-semibold">{{ $owner->customer?->name ?: '—' }}</div></div>
                    <div class="col-md-4"><span class="text-muted">{{ __('NINEA') }}</span><div class="fw-semibold">{{ $owner->tax_id ?: '—' }}</div></div>
                    <div class="col-12"><span class="text-muted">{{ __('Adresse') }}</span><div class="fw-semibold">{{ $owner->address ?: '—' }}</div></div>
                    @if($owner->notes)
                    <div class="col-12"><span class="text-muted">{{ __('Notes') }}</span><div>{{ $owner->notes }}</div></div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Coordonnées bancaires') }}</strong></div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Banque') }}</span><span>{{ $owner->bank_name ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Compte') }}</span><span>{{ $owner->bank_account ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">IBAN</span><span>{{ $owner->iban ?: '—' }}</span></div>
                    <hr>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Biens') }}</span><span class="fw-semibold">{{ $owner->properties->count() }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Mandats') }}</span><span class="fw-semibold">{{ $owner->mandates->count() }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Baux') }}</span><span class="fw-semibold">{{ $owner->leases->count() }}</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Biens') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Bien') }}</th><th>{{ __('Lots') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                        <tbody>
                        @forelse($owner->properties as $property)
                            <tr>
                                <td><a href="{{ route('realestate.properties.show', $property) }}">{{ $property->code }}</a></td>
                                <td>{{ $property->name }}</td>
                                <td>{{ $property->units->count() }}</td>
                                <td><span class="badge bg-secondary">{{ $property->statusLabel() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center">{{ __('Aucun bien.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Mandats') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Type') }}</th><th>{{ __('Période') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                        <tbody>
                        @forelse($owner->mandates as $mandate)
                            <tr>
                                <td><a href="{{ route('realestate.mandates.show', $mandate) }}">{{ $mandate->code }}</a></td>
                                <td>{{ $mandate->typeLabel() }}</td>
                                <td>{{ $mandate->start_date?->format('d/m/Y') }} @if($mandate->end_date) → {{ $mandate->end_date->format('d/m/Y') }} @endif</td>
                                <td><span class="badge bg-{{ $mandate->statusEnum()->color() }}">{{ $mandate->statusLabel() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center">{{ __('Aucun mandat.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Relevés de gérance') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Période') }}</th><th class="text-end">{{ __('Net à reverser') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                        <tbody>
                        @forelse($owner->statements->sortByDesc('id')->take(10) as $statement)
                            <tr>
                                <td><a href="{{ route('realestate.owner-statements.show', $statement) }}">{{ $statement->code }}</a></td>
                                <td>{{ $statement->period_start?->format('d/m/Y') }} → {{ $statement->period_end?->format('d/m/Y') }}</td>
                                <td class="text-end">{{ number_format((float) $statement->net_payable, 0, ',', ' ') }}</td>
                                <td><span class="badge bg-{{ $statement->statusEnum()->color() }}">{{ $statement->statusLabel() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center">{{ __('Aucun relevé.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Reversements') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Date') }}</th><th class="text-end">{{ __('Montant') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                        <tbody>
                        @forelse($owner->payouts->sortByDesc('id')->take(10) as $payout)
                            <tr>
                                <td>{{ $payout->code }}</td>
                                <td>{{ $payout->payout_date?->format('d/m/Y') }}</td>
                                <td class="text-end">{{ number_format((float) $payout->amount, 0, ',', ' ') }}</td>
                                <td><span class="badge bg-{{ $payout->statusEnum()->color() }}">{{ $payout->statusLabel() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center">{{ __('Aucun reversement.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

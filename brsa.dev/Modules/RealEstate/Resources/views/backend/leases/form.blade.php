@extends('backend.layout.main')

@section('content')
@php($l = $lease ?? null)
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-file-text"></i> {{ $l ? __('Modifier le bail') : __('Nouveau bail') }}</h4>
        <a href="{{ $l ? route('realestate.leases.show', $l) : route('realestate.leases.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    @include('realestate::backend.partials.alerts')

    <form method="POST" action="{{ $l ? route('realestate.leases.update', $l) : route('realestate.leases.store') }}">
        @csrf
        @if($l) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Parties et objet') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Code') }}</label>
                    <input type="text" name="code" class="form-control" value="{{ old('code', $l?->code) }}" placeholder="{{ __('Généré automatiquement') }}">
                </div>
                <div class="col-md-5">
                    <label class="form-label">{{ __('Lot') }} *</label>
                    <select name="unit_id" class="form-control" required>
                        <option value="">{{ __('— Choisir un lot —') }}</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}" @selected((int) old('unit_id', $l?->unit_id ?? ($selectedUnitId ?? 0)) === (int) $unit->id)>
                                {{ $unit->property?->name }} · {{ $unit->name }} ({{ $unit->statusLabel() }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Type de bail') }} *</label>
                    <select name="lease_type" class="form-control" required>
                        @foreach($leaseTypes as $key => $label)
                            <option value="{{ $key }}" @selected(old('lease_type', $l?->lease_type ?? 'residential') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Locataire') }} *</label>
                    <select name="tenant_id" class="form-control" required>
                        <option value="">{{ __('— Choisir —') }}</option>
                        @foreach($tenants as $tenant)
                            <option value="{{ $tenant->id }}" @selected((int) old('tenant_id', $l?->tenant_id) === (int) $tenant->id)>
                                {{ $tenant->company_name ?: $tenant->name }} @if($tenant->status === 'blacklisted') ({{ __('liste noire') }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Propriétaire') }} *</label>
                    <select name="owner_id" class="form-control" required>
                        <option value="">{{ __('— Choisir —') }}</option>
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}" @selected((int) old('owner_id', $l?->owner_id) === (int) $owner->id)>{{ $owner->company_name ?: $owner->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Mandat') }}</label>
                    <select name="mandate_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($mandates as $mandate)
                            <option value="{{ $mandate->id }}" @selected((int) old('mandate_id', $l?->mandate_id) === (int) $mandate->id)>{{ $mandate->code }} ({{ $mandate->mandate_type }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Durée et conditions financières') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Début') }} *</label>
                    <input type="date" name="start_date" class="form-control" required value="{{ old('start_date', $l?->start_date?->format('Y-m-d') ?? date('Y-m-d')) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Fin') }} *</label>
                    <input type="date" name="end_date" class="form-control" required value="{{ old('end_date', $l?->end_date?->format('Y-m-d') ?? date('Y-m-d', strtotime('+1 year'))) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Signature') }}</label>
                    <input type="date" name="signed_at" class="form-control" value="{{ old('signed_at', $l?->signed_at?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Jour de paiement') }} *</label>
                    <input type="number" min="1" max="28" name="payment_day" class="form-control" required value="{{ old('payment_day', $l?->payment_day ?? 1) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Loyer mensuel') }} *</label>
                    <input type="number" step="0.01" min="0" name="rent_amount" class="form-control" required value="{{ old('rent_amount', $l?->rent_amount ?? 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Charges mensuelles') }}</label>
                    <input type="number" step="0.01" min="0" name="charges_amount" class="form-control" value="{{ old('charges_amount', $l?->charges_amount ?? 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Dépôt de garantie') }}</label>
                    <input type="number" step="0.01" min="0" name="deposit_amount" class="form-control" value="{{ old('deposit_amount', $l?->deposit_amount ?? 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Indexation annuelle (fraction)') }}</label>
                    <input type="number" step="0.0001" min="0" name="indexation_rate" class="form-control" value="{{ old('indexation_rate', $l?->indexation_rate) }}" placeholder="0.02">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Préavis (jours)') }}</label>
                    <input type="number" min="0" max="365" name="notice_period_days" class="form-control" value="{{ old('notice_period_days', $l?->notice_period_days ?? 30) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Taxe (TVA)') }}</label>
                    <select name="tax_id" class="form-control">
                        <option value="">{{ __('— Aucune —') }}</option>
                        @foreach($taxes as $tax)
                            <option value="{{ $tax->id }}" @selected((int) old('tax_id', $l?->tax_id) === (int) $tax->id)>{{ $tax->name }} ({{ $tax->rate }} %)</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check">
                        <input type="checkbox" name="vat_applicable" value="1" class="form-check-input" id="vat_applicable" @checked(old('vat_applicable', $l?->vat_applicable))>
                        <label class="form-check-label" for="vat_applicable">{{ __('TVA applicable au loyer') }}</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Statut') }} *</label>
                    <select name="status" class="form-control" required>
                        @foreach(['draft' => __('Brouillon'), 'active' => __('En cours'), 'renewal_due' => __('Renouvellement à traiter'), 'terminated' => __('Résilié'), 'expired' => __('Échu'), 'cancelled' => __('Annulé')] as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $l?->status ?? 'draft') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $l ? __('Mettre à jour') : __('Créer le bail') }}</button>
        </div>
    </form>
</section>
@endsection

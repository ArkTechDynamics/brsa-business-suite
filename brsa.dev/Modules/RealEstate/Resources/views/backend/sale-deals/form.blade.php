@extends('backend.layout.main')

@section('content')
@php($d = $deal ?? null)
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-home-dollar"></i> {{ $d ? __('Modifier la transaction') : __('Nouvelle transaction de vente') }}</h4>
        <a href="{{ route('realestate.sale-deals.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    @include('realestate::backend.partials.alerts')

    <form method="POST" action="{{ $d ? route('realestate.sale-deals.update', $d) : route('realestate.sale-deals.store') }}">
        @csrf
        @if($d) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Transaction') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Code') }}</label>
                    <input type="text" name="code" class="form-control" value="{{ old('code', $d?->code) }}" placeholder="{{ __('Généré automatiquement') }}">
                </div>
                <div class="col-md-5">
                    <label class="form-label">{{ __('Acheteur (client)') }} *</label>
                    <select name="buyer_customer_id" class="form-control" required>
                        <option value="">{{ __('— Choisir —') }}</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((int) old('buyer_customer_id', $d?->buyer_customer_id) === (int) $customer->id)>{{ $customer->company_name ?: $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Statut') }} *</label>
                    <select name="status" class="form-control" required>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $d?->status ?? 'prospect') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Bien') }}</label>
                    <select name="property_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($properties as $property)
                            <option value="{{ $property->id }}" @selected((int) old('property_id', $d?->property_id) === (int) $property->id)>{{ $property->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Lot') }}</label>
                    <select name="unit_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}" @selected((int) old('unit_id', $d?->unit_id) === (int) $unit->id)>{{ $unit->property?->name }} · {{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Mandat') }}</label>
                    <select name="mandate_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($mandates as $mandate)
                            <option value="{{ $mandate->id }}" @selected((int) old('mandate_id', $d?->mandate_id) === (int) $mandate->id)>{{ $mandate->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Prix de vente') }} *</label>
                    <input type="number" step="0.01" min="0" name="deal_price" class="form-control" required value="{{ old('deal_price', $d?->deal_price ?? 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Commission agence (HT)') }}</label>
                    <input type="number" step="0.01" min="0" name="commission_amount" class="form-control" value="{{ old('commission_amount', $d?->commission_amount ?? 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Devis lié (ID)') }}</label>
                    <input type="number" min="0" name="quotation_id" class="form-control" value="{{ old('quotation_id', $d?->quotation_id) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Vente liée (ID)') }}</label>
                    <input type="number" min="0" name="sale_id" class="form-control" value="{{ old('sale_id', $d?->sale_id) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Date de réalisation') }}</label>
                    <input type="date" name="completed_at" class="form-control" value="{{ old('completed_at', $d?->completed_at?->format('Y-m-d')) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <textarea name="notes" rows="3" class="form-control">{{ old('notes', $d?->notes) }}</textarea>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $d ? __('Mettre à jour') : __('Créer la transaction') }}</button>
        </div>
    </form>
</section>
@endsection

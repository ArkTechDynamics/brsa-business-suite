@extends('backend.layout.main')

@section('content')
@php
    $d = $dossier ?? null;
@endphp
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-ship"></i> {{ $d ? __('Modifier le dossier') : __('Nouveau dossier de transit') }}</h4>
        <a href="{{ $d ? route('transit.dossiers.show', $d) : route('transit.dossiers.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $d ? route('transit.dossiers.update', $d) : route('transit.dossiers.store') }}">
        @csrf
        @if($d) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Informations générales') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">{{ __('Référence') }}</label>
                    <input type="text" name="reference_no" class="form-control" value="{{ old('reference_no', $d?->reference_no) }}" placeholder="{{ __('Générée automatiquement si vide') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Client') }}</label>
                    <select name="customer_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((int) old('customer_id', $d?->customer_id) === (int) $customer->id)>
                                {{ $customer->company_name ?: $customer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Type d\'opération') }} *</label>
                    <select name="type" class="form-control" required>
                        @foreach($types as $key => $label)
                            <option value="{{ $key }}" @selected(old('type', $d?->type ?? 'import') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Régime / nature marchandise') }}</label>
                    <input type="text" name="regime" class="form-control" value="{{ old('regime', $d?->regime) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('N° BL / LTA') }}</label>
                    <input type="text" name="bl_number" class="form-control" value="{{ old('bl_number', $d?->bl_number) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Nombre de conteneurs') }}</label>
                    <input type="number" min="0" name="container_count" class="form-control" value="{{ old('container_count', $d?->container_count ?? 0) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Port d\'origine') }}</label>
                    <input type="text" name="port_origin" class="form-control" value="{{ old('port_origin', $d?->port_origin) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Port de destination') }}</label>
                    <input type="text" name="port_destination" class="form-control" value="{{ old('port_destination', $d?->port_destination ?? 'Dakar') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Date d\'arrivée') }}</label>
                    <input type="date" name="arrival_date" class="form-control" value="{{ old('arrival_date', $d?->arrival_date?->format('Y-m-d')) }}">
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Valeurs et suivi') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">{{ __('Valeur déclarée en douane') }}</label>
                    <input type="number" step="0.01" min="0" name="declared_value" class="form-control" value="{{ old('declared_value', $d?->declared_value ?? 0) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Devise') }}</label>
                    <select name="currency_id" class="form-control">
                        @foreach($currencies as $currency)
                            <option value="{{ $currency->id }}" @selected((int) old('currency_id', $d?->currency_id) === (int) $currency->id)>{{ $currency->name }} ({{ $currency->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Taux de change') }}</label>
                    <input type="number" step="0.00000001" name="exchange_rate" class="form-control" value="{{ old('exchange_rate', $d?->exchange_rate ?? 1) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Statut') }} *</label>
                    <select name="status" class="form-control" required>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $d?->status ?? 'draft') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Avancement (%)') }}</label>
                    <input type="number" min="0" max="100" name="progress" class="form-control" value="{{ old('progress', $d?->progress ?? 0) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Opérateur assigné') }}</label>
                    <select name="assigned_to" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" @selected((int) old('assigned_to', $d?->assigned_to) === (int) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Notes internes') }}</label>
                    <textarea name="notes" rows="3" class="form-control">{{ old('notes', $d?->notes) }}</textarea>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $d ? __('Mettre à jour') : __('Créer le dossier') }}</button>
        </div>
    </form>
</section>
@endsection

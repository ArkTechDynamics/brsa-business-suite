@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
            <h4 class="mb-0"><i class="ti ti-settings"></i> {{ __('Paramètres flotte') }}</h4>
            <small class="text-muted">{{ __('Seuils d\'alerte, entretien préventif et valeurs de référence') }}</small>
        </div>
    </div>

    @include('fleet::backend.partials.flashes')

    <div class="row">
        <div class="col-lg-7 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Réglages') }}</strong></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('fleet.settings.update') }}">
                        @csrf @method('PUT')
                        <div class="form-group">
                            <label class="form-label">{{ __('Seuils d\'alerte documents (jours, séparés par virgule)') }} *</label>
                            <input type="text" name="alert_document_days" required class="form-control" value="{{ $settings['alert_document_days'] }}">
                            <small class="text-muted">{{ __('Ex. 30,15,7 : information à J-30, avertissement à J-15, critique à J-7.') }}</small>
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('Alerte incident ouvert au-delà de (jours)') }} *</label>
                            <input type="number" min="1" max="365" name="alert_incident_days" required class="form-control" value="{{ $settings['alert_incident_days'] }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('Seuil de consommation anormale (% au-dessus de la moyenne)') }} *</label>
                            <input type="number" min="5" max="100" name="consumption_alert_threshold" required class="form-control" value="{{ $settings['consumption_alert_threshold'] }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('Prochain entretien : intervalle kilométrique (km)') }} *</label>
                            <input type="number" min="1000" max="100000" name="maintenance_next_km" required class="form-control" value="{{ $settings['maintenance_next_km'] }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('Prochain entretien : intervalle en jours') }} *</label>
                            <input type="number" min="30" max="730" name="maintenance_next_days" required class="form-control" value="{{ $settings['maintenance_next_days'] }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('Prix carburant de référence (FCFA / litre)') }}</label>
                            <input type="number" step="0.0001" min="0" name="default_fuel_price" class="form-control" value="{{ $settings['default_fuel_price'] }}">
                        </div>
                        <button class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ __('Enregistrer les paramètres') }}</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5 mb-3">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Référentiels (configuration du module)') }}</strong></div>
                <div class="card-body small">
                    <div class="mb-3">
                        <div class="text-muted">{{ __('Préfixes de numérotation') }}</div>
                        @foreach(($config['prefixes'] ?? []) as $key => $prefix)
                            <span class="badge badge-light border">{{ $prefix }}-{{ date('Y') }}-000001</span>
                        @endforeach
                    </div>
                    <div class="mb-3">
                        <div class="text-muted">{{ __('Unités de compteur') }}</div>
                        @foreach(($config['odometer_units'] ?? []) as $key => $label)
                            <span class="badge badge-light border">{{ $label }}</span>
                        @endforeach
                    </div>
                    <div class="mb-3">
                        <div class="text-muted">{{ __('Modes de paiement carburant') }}</div>
                        @foreach(($config['payment_methods'] ?? []) as $key => $label)
                            <span class="badge badge-light border">{{ $label }}</span>
                        @endforeach
                    </div>
                    <div class="mb-0">
                        <div class="text-muted">{{ __('Types de véhicules et statuts') }}</div>
                        @foreach(\Modules\Fleet\Enums\VehicleType::cases() as $type)
                            <span class="badge badge-{{ $type->color() }}">{{ $type->label() }}</span>
                        @endforeach
                        <div class="mt-1">
                        @foreach(\Modules\Fleet\Enums\VehicleStatus::cases() as $status)
                            <span class="badge badge-{{ $status->color() }}">{{ $status->label() }}</span>
                        @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

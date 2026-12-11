@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="mb-3">
        <h4 class="mb-0"><i class="ti ti-settings"></i> {{ __('Paramètres immobilier') }}</h4>
        <small class="text-muted">{{ __('Taux par défaut et numérotation des documents') }}</small>
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Taux par défaut') }}</strong></div>
                <div class="card-body">
                    <form action="{{ route('realestate.settings.update') }}" method="POST" class="row g-3">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Honoraires de gérance (%)') }}</label>
                            <input type="number" step="0.01" min="0" max="100" name="management_fee_rate" class="form-control" required value="{{ old('management_fee_rate', $managementFeeRate) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Commission location / vente (%)') }}</label>
                            <input type="number" step="0.01" min="0" max="100" name="commission_rate" class="form-control" required value="{{ old('commission_rate', $commissionRate) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('TVA sur honoraires (%)') }}</label>
                            <input type="number" step="0.01" min="0" max="100" name="vat_rate" class="form-control" required value="{{ old('vat_rate', $vatRate) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Délai de grâce impayés (jours)') }}</label>
                            <input type="number" min="0" max="60" name="rent_grace_days" class="form-control" required value="{{ old('rent_grace_days', $rentGraceDays) }}">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ __('Enregistrer') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Numérotation') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>{{ __('Document') }}</th><th>{{ __('Préfixe') }}</th><th>{{ __('Exemple') }}</th></tr></thead>
                        <tbody>
                        @foreach($references as $key => $reference)
                            <tr>
                                <td>{{ $key }}</td>
                                <td><span class="badge bg-secondary">{{ $reference['prefix'] }}</span></td>
                                <td>{{ $reference['prefix'] }}-{{ date('Y') }}-{{ str_pad('1', $reference['padding'] ?? 6, '0', STR_PAD_LEFT) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="mb-3">
        <h4 class="mb-0"><i class="ti ti-chart-bar"></i> {{ __('Rapports immobiliers') }}</h4>
        <small class="text-muted">{{ __('Rentabilité, encaissements et impayés') }}</small>
    </div>

    <div class="row g-3">
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5><i class="ti ti-chart-line"></i> {{ __('Rentabilité par bien') }}</h5>
                    <p class="text-muted">{{ __('Loyers encaissés, travaux et rendement rapportés à la valeur du bien.') }}</p>
                    <a href="{{ route('realestate.reports.profitability') }}" class="btn btn-outline-primary btn-sm">{{ __('Ouvrir le rapport') }}</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5><i class="ti ti-alert-circle"></i> {{ __('Créances et balance âgée') }}</h5>
                    <p class="text-muted">{{ __('Factures de loyer non soldées, classées par ancienneté.') }}</p>
                    <a href="{{ route('realestate.reports.receivables') }}" class="btn btn-outline-primary btn-sm">{{ __('Ouvrir le rapport') }}</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5><i class="ti ti-receipt"></i> {{ __('Loyers et quittances') }}</h5>
                    <p class="text-muted">{{ __('Suivi des factures émises, encaissements et quittances.') }}</p>
                    <a href="{{ route('realestate.rents.index') }}" class="btn btn-outline-primary btn-sm">{{ __('Voir les loyers') }}</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-settings"></i> {{ __('Paramètres BTP') }}</h4>
            <small class="text-muted">{{ __('Valeurs par défaut du module construction') }}</small>
        </div>
        <a href="{{ route('construction.dashboard') }}" class="btn btn-light">{{ __('Tableau de bord') }}</a>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Valeurs par défaut') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tbody>
                        @foreach($settings as $label => $value)
                            <tr><th class="text-muted fw-normal">{{ $label }}</th><td class="text-end fw-semibold">{{ $value }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                    <p class="text-muted small mt-3 mb-0">
                        {{ __('Ces valeurs proviennent de la configuration du module. Les taux de retenue et d\'avance se règlent chantier par chantier.') }}
                    </p>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Nomenclatures') }}</strong></div>
                <div class="card-body row g-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">{{ __('Types de chantier') }}</h6>
                        <ul class="list-unstyled small mb-0">
                            @foreach($siteTypes as $label)<li>{{ $label }}</li>@endforeach
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">{{ __('Types de contrat') }}</h6>
                        <ul class="list-unstyled small mb-0">
                            @foreach($contractTypes as $label)<li>{{ $label }}</li>@endforeach
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">{{ __('Unités de mesure') }}</h6>
                        <ul class="list-unstyled small mb-0">
                            @foreach($units as $label)<li>{{ $label }}</li>@endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

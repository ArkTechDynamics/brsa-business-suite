@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0"><i class="ti ti-chart-line"></i> {{ __('Rentabilité par bien') }}</h4>
            <small class="text-muted">{{ __('Loyers encaissés - travaux = revenu net ; rendement sur valeur vénale.') }}</small>
        </div>
        <a href="{{ route('realestate.reports.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Bien') }}</th>
                            <th>{{ __('Propriétaire') }}</th>
                            <th>{{ __('Ville') }}</th>
                            <th class="text-end">{{ __('Lots') }}</th>
                            <th class="text-end">{{ __('Loyers encaissés') }}</th>
                            <th class="text-end">{{ __('Travaux') }}</th>
                            <th class="text-end">{{ __('Revenu net') }}</th>
                            <th class="text-end">{{ __('Valeur du bien') }}</th>
                            <th class="text-end">{{ __('Rendement') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($properties as $row)
                        <tr>
                            <td><a href="{{ route('realestate.properties.show', $row['property']) }}">{{ $row['property']->code }}</a> · {{ $row['property']->name }}</td>
                            <td>{{ $row['property']->owner?->displayName() ?: '—' }}</td>
                            <td>{{ $row['property']->city }}</td>
                            <td class="text-end">{{ $row['units'] }}</td>
                            <td class="text-end">{{ number_format($row['collected'], 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format($row['charges'], 0, ',', ' ') }}</td>
                            <td class="text-end fw-semibold {{ $row['net'] < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($row['net'], 0, ',', ' ') }}</td>
                            <td class="text-end">{{ $row['value'] > 0 ? number_format($row['value'], 0, ',', ' ') : '—' }}</td>
                            <td class="text-end">{{ $row['yield'] !== null ? $row['yield'] . ' %' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-muted text-center">{{ __('Aucun bien.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

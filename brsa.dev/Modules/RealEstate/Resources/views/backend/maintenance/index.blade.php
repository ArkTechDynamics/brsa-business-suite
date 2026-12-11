@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-tool"></i> {{ __('Maintenance') }}</h4>
            <small class="text-muted">{{ __('Interventions, prestataires et coûts de travaux') }}</small>
        </div>
        @can('realestate-maintenance-manage')
        <a href="{{ route('realestate.maintenance.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouvelle demande') }}</a>
        @endcan
    </div>

    @include('realestate::backend.partials.alerts')

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Titre ou description…') }}">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach(['reported' => __('Signalé'), 'approved' => __('Approuvé'), 'in_progress' => __('En cours'), 'completed' => __('Terminé'), 'cancelled' => __('Annulé')] as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="priority" class="form-control">
                        <option value="">{{ __('Toutes les priorités') }}</option>
                        @foreach($priorities as $key => $label)
                            <option value="{{ $key }}" @selected(request('priority') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-secondary w-100" type="submit"><i class="ti ti-search"></i> {{ __('Filtrer') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Demande') }}</th>
                            <th>{{ __('Lot / bien') }}</th>
                            <th>{{ __('Locataire') }}</th>
                            <th>{{ __('Priorité') }}</th>
                            <th>{{ __('Prestataire') }}</th>
                            <th class="text-end">{{ __('Estimation') }}</th>
                            <th class="text-end">{{ __('Coût réel') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $maintenance)
                        <tr>
                            <td>{{ $maintenance->reported_at?->format('d/m/Y') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $maintenance->title }}</div>
                                <div class="text-muted small text-truncate" style="max-width: 260px">{{ $maintenance->description }}</div>
                            </td>
                            <td>{{ $maintenance->unit?->name }}<div class="text-muted small">{{ $maintenance->unit?->property?->name }}</div></td>
                            <td>{{ $maintenance->tenant?->displayName() ?: '—' }}</td>
                            <td>{{ $maintenance->priorityLabel() }}</td>
                            <td>{{ $maintenance->supplier?->name ?: '—' }}</td>
                            <td class="text-end">{{ $maintenance->estimated_cost !== null ? number_format((float) $maintenance->estimated_cost, 0, ',', ' ') : '—' }}</td>
                            <td class="text-end">{{ $maintenance->actual_cost !== null ? number_format((float) $maintenance->actual_cost, 0, ',', ' ') : '—' }}</td>
                            <td><span class="badge bg-{{ $maintenance->statusEnum()->color() }}">{{ $maintenance->statusLabel() }}</span></td>
                            <td class="text-end">
                                @can('realestate-maintenance-manage')
                                <a href="{{ route('realestate.maintenance.edit', $maintenance) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">{{ __('Aucune demande de maintenance.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $requests->links() }}
        </div>
    </div>
</section>
@endsection

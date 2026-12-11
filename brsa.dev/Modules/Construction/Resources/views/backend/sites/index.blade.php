@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-building"></i> {{ __('Chantiers BTP') }}</h4>
            <small class="text-muted">{{ __('Chantiers, avancement et marge') }}</small>
        </div>
        @can('construction-site-create')
        <a href="{{ route('construction.sites.create') }}" class="btn btn-info">
            <i class="ti ti-plus"></i> {{ __('Nouveau chantier') }}
        </a>
        @endcan
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Code, nom, ville…') }}">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="customer_id" class="form-control">
                        <option value="">{{ __('Tous les clients') }}</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) request('customer_id') === (string) $customer->id)>{{ $customer->company_name ?: $customer->name }}</option>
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
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Chantier') }}</th>
                            <th>{{ __('Client') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th style="min-width:140px">{{ __('Avancement') }}</th>
                            <th class="text-end">{{ __('Contrat') }}</th>
                            <th class="text-end">{{ __('Marge prév.') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($sites as $site)
                        @php $summary = $summaries[$site->id] ?? []; @endphp
                        <tr>
                            <td>
                                <a href="{{ route('construction.sites.show', $site) }}" class="fw-semibold">{{ $site->code }}</a>
                                <div class="text-muted small">{{ $site->start_date?->format('d/m/Y') }} → {{ $site->planned_end_date?->format('d/m/Y') }}</div>
                            </td>
                            <td>
                                {{ $site->name }}
                                <div class="text-muted small">{{ config('construction.site_types.' . $site->site_type, $site->site_type) }}{{ $site->city ? ' · ' . $site->city : '' }}</div>
                            </td>
                            <td>{{ $site->customer?->company_name ?: $site->customer?->name ?: '—' }}</td>
                            <td><span class="badge bg-{{ $site->status?->color() ?? 'secondary' }}">{{ $site->statusLabel() }}</span></td>
                            <td>
                                <div class="progress" style="height:8px">
                                    <div class="progress-bar" style="width: {{ min(100, (float) ($summary['physical_progress'] ?? 0)) }}%"></div>
                                </div>
                                <small class="text-muted">{{ number_format((float) ($summary['physical_progress'] ?? 0), 1, ',', ' ') }} %</small>
                            </td>
                            <td class="text-end">{{ number_format((float) $site->contract_amount, 0, ',', ' ') }}</td>
                            <td class="text-end {{ ((float) ($summary['forecast_margin'] ?? 0)) < 0 ? 'text-danger' : 'text-success' }}">
                                {{ number_format((float) ($summary['forecast_margin'] ?? 0), 0, ',', ' ') }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('construction.sites.show', $site) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('construction-site-edit')
                                <a href="{{ route('construction.sites.edit', $site) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                @endcan
                                @can('construction-site-delete')
                                <form action="{{ route('construction.sites.destroy', $site) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer ce chantier ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Supprimer') }}"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucun chantier pour le moment.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            {{ $sites->links() }}
        </div>
    </div>
</section>
@endsection

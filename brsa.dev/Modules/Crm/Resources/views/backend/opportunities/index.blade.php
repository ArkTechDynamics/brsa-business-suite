@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-target"></i> {{ __('Opportunités') }}</h4>
            <small class="text-muted">{{ __('Affaires en cours, gagnées et perdues') }}</small>
        </div>
        <div class="d-flex gap-2">
            @can('crm-opportunity-create')
            <a href="{{ route('crm.opportunities.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouvelle opportunité') }}</a>
            @endcan
            @can('crm-opportunity-view')
            <a href="{{ route('crm.pipeline.index') }}" class="btn btn-outline-secondary"><i class="ti ti-layout-kanban"></i> {{ __('Pipeline') }}</a>
            @endcan
        </div>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Code ou nom…') }}">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous statuts') }}</option>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="stage_id" class="form-control">
                        <option value="">{{ __('Toutes étapes') }}</option>
                        @foreach($stages as $stage)
                            <option value="{{ $stage->id }}" @selected((int) request('stage_id') === (int) $stage->id)>{{ $stage->pipeline?->name }} · {{ $stage->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="owner_id" class="form-control">
                        <option value="">{{ __('Tous responsables') }}</option>
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}" @selected((int) request('owner_id') === (int) $owner->id)>{{ $owner->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-secondary w-100" type="submit"><i class="ti ti-search"></i> {{ __('Rechercher') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Opportunité') }}</th>
                            <th>{{ __('Client / prospect') }}</th>
                            <th>{{ __('Étape') }}</th>
                            <th>{{ __('Probabilité') }}</th>
                            <th class="text-end">{{ __('Montant XOF') }}</th>
                            <th>{{ __('Clôture prévue') }}</th>
                            <th>{{ __('Responsable') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($opportunities as $opportunity)
                        <tr>
                            <td><a href="{{ route('crm.opportunities.show', $opportunity) }}" class="fw-semibold">{{ $opportunity->code }}</a></td>
                            <td>{{ $opportunity->name }}</td>
                            <td>
                                {{ $opportunity->customer?->company_name ?: $opportunity->customer?->name ?: ($opportunity->lead?->name ?: '—') }}
                            </td>
                            <td>
                                <span class="badge bg-light text-dark">{{ $opportunity->stage?->name ?: '—' }}</span>
                                <div class="small text-muted">{{ $opportunity->stage?->pipeline?->name }}</div>
                            </td>
                            <td>{{ (int) $opportunity->probability }} %</td>
                            <td class="text-end text-nowrap">{{ number_format((float) $opportunity->amount_xof, 0, ',', ' ') }}</td>
                            <td>{{ $opportunity->expected_close_date?->format('d/m/Y') ?: '—' }}</td>
                            <td>{{ $opportunity->owner?->name ?: '—' }}</td>
                            <td><span class="badge bg-{{ $opportunity->statusColor() }}">{{ $opportunity->statusLabel() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('crm.opportunities.show', $opportunity) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('crm-opportunity-edit')
                                <a href="{{ route('crm.opportunities.edit', $opportunity) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                @endcan
                                @can('crm-opportunity-delete')
                                <form action="{{ route('crm.opportunities.destroy', $opportunity) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer cette opportunité ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Supprimer') }}"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">{{ __('Aucune opportunité pour le moment.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            {{ $opportunities->links() }}
        </div>
    </div>
</section>
@endsection

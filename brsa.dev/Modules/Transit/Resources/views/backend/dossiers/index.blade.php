@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-ship"></i> {{ __('Dossiers de transit') }}</h4>
            <small class="text-muted">{{ __('Transit douanier, logistique et opérations portuaires') }}</small>
        </div>
        @can('transit-dossiers-add')
        <a href="{{ route('transit.dossiers.create') }}" class="btn btn-info">
            <i class="ti ti-plus"></i> {{ __('Nouveau dossier') }}
        </a>
        @endcan
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                           placeholder="{{ __('Référence, BL, régime…') }}">
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-secondary w-100" type="submit"><i class="ti ti-search"></i> {{ __('Rechercher') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Référence') }}</th>
                            <th>{{ __('Client') }}</th>
                            <th>{{ __('Type / régime') }}</th>
                            <th>{{ __('BL') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Avancement') }}</th>
                            <th>{{ __('Opérateur') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dossiers as $dossier)
                        <tr>
                            <td>
                                <a href="{{ route('transit.dossiers.show', $dossier) }}" class="fw-semibold">{{ $dossier->reference_no }}</a>
                                <div class="text-muted small">{{ $dossier->arrival_date?->format('d/m/Y') }}</div>
                            </td>
                            <td>{{ $dossier->customer?->company_name ?: $dossier->customer?->name ?: '—' }}</td>
                            <td>
                                <div>{{ config('transit.dossier_types.' . $dossier->type, $dossier->type) }}</div>
                                <div class="text-muted small">{{ $dossier->regime ?: '—' }}</div>
                            </td>
                            <td>{{ $dossier->bl_number ?: '—' }}</td>
                            <td><span class="badge bg-secondary">{{ $dossier->statusLabel() }}</span></td>
                            <td style="min-width:120px">
                                <div class="progress" style="height:8px">
                                    <div class="progress-bar" style="width: {{ (int) $dossier->progress }}%"></div>
                                </div>
                                <small class="text-muted">{{ (int) $dossier->progress }} %</small>
                            </td>
                            <td>{{ $dossier->assignee?->name ?: '—' }}</td>
                            <td class="text-end">
                                <a href="{{ route('transit.dossiers.show', $dossier) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('transit-dossiers-edit')
                                <a href="{{ route('transit.dossiers.edit', $dossier) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                @endcan
                                @can('transit-dossiers-delete')
                                <form action="{{ route('transit.dossiers.destroy', $dossier) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer ce dossier ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Supprimer') }}"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucun dossier de transit pour le moment.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $dossiers->links() }}
        </div>
    </div>
</section>
@endsection

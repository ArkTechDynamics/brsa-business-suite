@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-user-search"></i> {{ __('Prospects') }}</h4>
            <small class="text-muted">{{ __('Qualification et conversion des prospects en clients') }}</small>
        </div>
        @can('crm-lead-create')
        <a href="{{ route('crm.leads.create') }}" class="btn btn-info"><i class="ti ti-plus"></i> {{ __('Nouveau prospect') }}</a>
        @endcan
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                           placeholder="{{ __('Code, nom, société, email, téléphone…') }}">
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
                    <select name="source_id" class="form-control">
                        <option value="">{{ __('Toutes sources') }}</option>
                        @foreach($sources as $source)
                            <option value="{{ $source->id }}" @selected((int) request('source_id') === (int) $source->id)>{{ $source->name }}</option>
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
                            <th>{{ __('Prospect') }}</th>
                            <th>{{ __('Contact') }}</th>
                            <th>{{ __('Source') }}</th>
                            <th>{{ __('Responsable') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Prochaine activité') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($leads as $lead)
                        <tr>
                            <td><a href="{{ route('crm.leads.show', $lead) }}" class="fw-semibold">{{ $lead->code }}</a></td>
                            <td>
                                <div class="fw-semibold">{{ $lead->name }}</div>
                                <div class="small text-muted">{{ $lead->company_name ?: '—' }}</div>
                            </td>
                            <td>
                                <div class="small">{{ $lead->contact_name ?: '—' }}</div>
                                <div class="small text-muted">{{ $lead->phone ?: $lead->email ?: '—' }}</div>
                            </td>
                            <td>{{ $lead->source?->name ?: '—' }}</td>
                            <td>{{ $lead->owner?->name ?: '—' }}</td>
                            <td><span class="badge bg-{{ $lead->statusColor() }}">{{ $lead->statusLabel() }}</span></td>
                            <td class="small">
                                @if($lead->next_activity_at)
                                    <span class="{{ $lead->next_activity_at->isPast() ? 'text-danger fw-semibold' : '' }}">{{ $lead->next_activity_at->format('d/m/Y H:i') }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('crm.leads.show', $lead) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}"><i class="ti ti-eye"></i></a>
                                @can('crm-lead-edit')
                                <a href="{{ route('crm.leads.edit', $lead) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}"><i class="ti ti-edit"></i></a>
                                @endcan
                                @can('crm-lead-delete')
                                <form action="{{ route('crm.leads.destroy', $lead) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer ce prospect ?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Supprimer') }}"><i class="ti ti-trash"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucun prospect pour le moment.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            {{ $leads->links() }}
        </div>
    </div>
</section>
@endsection

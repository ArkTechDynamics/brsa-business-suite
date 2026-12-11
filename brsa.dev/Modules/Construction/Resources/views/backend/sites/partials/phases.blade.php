@php $editing = $site->phases->firstWhere('id', (int) request('edit')); @endphp
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('Phase') }}</th><th>{{ __('Lot') }}</th>
            <th>{{ __('Début prévu') }}</th><th>{{ __('Fin prévue') }}</th>
            <th style="min-width:120px">{{ __('Avancement') }}</th><th class="text-end">{{ __('Poids') }}</th>
            <th>{{ __('Statut') }}</th><th class="text-end">{{ __('Action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($site->phases as $phase)
            <tr class="{{ $phase->isDelayed() ? 'table-warning' : '' }}">
                <td>{{ $phase->name }}</td>
                <td>{{ $phase->lot?->code ?: '—' }}</td>
                <td>{{ $phase->planned_start?->format('d/m/Y') ?: '—' }}</td>
                <td>{{ $phase->planned_end?->format('d/m/Y') ?: '—' }}</td>
                <td>
                    <div class="progress" style="height:6px"><div class="progress-bar" style="width: {{ min(100, (float) $phase->progress_percent) }}%"></div></div>
                    <small class="text-muted">{{ number_format((float) $phase->progress_percent, 1, ',', ' ') }} %</small>
                </td>
                <td class="text-end">{{ number_format((float) $phase->weight, 2, ',', ' ') }}</td>
                <td><span class="badge bg-{{ $phase->status?->color() ?? 'secondary' }}">{{ $phase->statusLabel() }}</span></td>
                <td class="text-end">
                    @can('construction-phase-manage')
                    <a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'phases', 'edit' => $phase->id]) }}#phases" class="btn btn-sm btn-outline-secondary"><i class="ti ti-edit"></i></a>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-muted text-center">{{ __('Aucune phase planifiée.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@can('construction-phase-manage')
<form method="POST" action="{{ $editing ? route('construction.phases.update', $editing) : route('construction.phases.store', $site) }}" class="row g-2 border-top pt-3">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="col-12"><strong class="small">{{ $editing ? __('Modifier la phase') : __('Ajouter une phase') }}</strong></div>
    <div class="col-md-3"><input type="text" name="name" required class="form-control form-control-sm" placeholder="{{ __('Nom de la phase') }} *" value="{{ old('name', $editing?->name) }}"></div>
    <div class="col-md-2">
        <select name="lot_id" class="form-control form-control-sm">
            <option value="">{{ __('Lot') }}</option>
            @foreach($lots as $lot)
                <option value="{{ $lot->id }}" @selected((int) old('lot_id', $editing?->lot_id) === (int) $lot->id)>{{ $lot->code }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="planned_start" required class="form-control form-control-sm" value="{{ old('planned_start', $editing?->planned_start?->format('Y-m-d')) }}"></div>
    <div class="col-md-2"><input type="date" name="planned_end" required class="form-control form-control-sm" value="{{ old('planned_end', $editing?->planned_end?->format('Y-m-d')) }}"></div>
    <div class="col-md-1"><input type="number" step="0.01" min="0" max="100" name="progress_percent" class="form-control form-control-sm" placeholder="{{ __('Avanc. %') }}" value="{{ old('progress_percent', $editing?->progress_percent ?? 0) }}"></div>
    <div class="col-md-1"><input type="number" step="0.01" min="0" name="weight" class="form-control form-control-sm" placeholder="{{ __('Poids') }}" value="{{ old('weight', $editing?->weight ?? 1) }}"></div>
    <div class="col-md-1">
        <select name="status" class="form-control form-control-sm">
            @foreach($phaseStatuses as $key => $label)
                <option value="{{ $key }}" @selected(old('status', $editing?->status?->value ?? 'pending') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="actual_start" class="form-control form-control-sm" value="{{ old('actual_start', $editing?->actual_start?->format('Y-m-d')) }}"></div>
    <div class="col-md-2"><input type="date" name="actual_end" class="form-control form-control-sm" value="{{ old('actual_end', $editing?->actual_end?->format('Y-m-d')) }}"></div>
    <div class="col-md-1"><button class="btn btn-sm btn-info w-100"><i class="ti {{ $editing ? 'ti-device-floppy' : 'ti-plus' }}"></i></button></div>
    @if($editing)
    <div class="col-md-2"><a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'phases']) }}#phases" class="btn btn-sm btn-light w-100">{{ __('Annuler') }}</a></div>
    @endif
</form>
@endcan

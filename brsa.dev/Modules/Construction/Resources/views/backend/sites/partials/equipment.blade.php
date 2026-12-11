@php $editing = $site->equipmentAssignments->firstWhere('id', (int) request('edit')); @endphp
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('Engin / actif') }}</th><th>{{ __('Opérateur') }}</th><th>{{ __('Période') }}</th>
            <th class="text-end">{{ __('Taux horaire') }}</th><th class="text-end">{{ __('Heures') }}</th>
            <th class="text-end">{{ __('Coût total') }}</th><th>{{ __('Statut') }}</th><th class="text-end">{{ __('Action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($site->equipmentAssignments as $assignment)
            <tr>
                <td>{{ $assignment->asset?->name ?: ('#' . $assignment->asset_id) }}</td>
                <td>{{ $assignment->operator?->name ?: '—' }}</td>
                <td class="small">{{ $assignment->assigned_from?->format('d/m/Y') }} → {{ $assignment->assigned_until?->format('d/m/Y') ?: '…' }}</td>
                <td class="text-end">{{ number_format((float) $assignment->hourly_rate, 0, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $assignment->hours_used, 2, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $assignment->total_cost, 0, ',', ' ') }}</td>
                <td><span class="badge bg-{{ $assignment->status === 'active' ? 'success' : 'secondary' }}">{{ $assignment->status === 'active' ? __('Affecté') : __('Rendu') }}</span></td>
                <td class="text-end">
                    @can('construction-equipment-manage')
                    <a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'equipment', 'edit' => $assignment->id]) }}#equipment" class="btn btn-sm btn-outline-secondary"><i class="ti ti-edit"></i></a>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-muted text-center">{{ __('Aucun engin affecté.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@can('construction-equipment-manage')
<form method="POST" action="{{ $editing ? route('construction.equipment.update', $editing) : route('construction.equipment.store', $site) }}" class="row g-2 border-top pt-3">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="col-12"><strong class="small">{{ $editing ? __('Modifier l\'affectation') : __('Affecter un engin / matériel') }}</strong></div>
    <div class="col-md-3">
        @if($assets->isNotEmpty())
            <select name="asset_id" class="form-control form-control-sm" required>
                <option value="">{{ __('Engin / actif') }} *</option>
                @foreach($assets as $asset)
                    <option value="{{ $asset->id }}" @selected((int) old('asset_id', $editing?->asset_id) === (int) $asset->id)>{{ $asset->code }} · {{ $asset->name }}</option>
                @endforeach
            </select>
        @else
            <input type="number" name="asset_id" required class="form-control form-control-sm" placeholder="{{ __('ID actif') }} *" value="{{ old('asset_id', $editing?->asset_id) }}">
        @endif
    </div>
    <div class="col-md-2"><input type="date" name="assigned_from" required class="form-control form-control-sm" value="{{ old('assigned_from', $editing?->assigned_from?->format('Y-m-d') ?? now()->toDateString()) }}"></div>
    <div class="col-md-2"><input type="date" name="assigned_until" class="form-control form-control-sm" value="{{ old('assigned_until', $editing?->assigned_until?->format('Y-m-d')) }}"></div>
    <div class="col-md-2">
        <select name="operator_id" class="form-control form-control-sm">
            <option value="">{{ __('Opérateur') }}</option>
            @foreach($users as $user)
                <option value="{{ $user->id }}" @selected((int) old('operator_id', $editing?->operator_id) === (int) $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-1"><input type="number" step="0.01" min="0" name="hourly_rate" required class="form-control form-control-sm" placeholder="{{ __('Taux/h') }}" value="{{ old('hourly_rate', $editing?->hourly_rate ?? 0) }}"></div>
    <div class="col-md-1"><input type="number" step="0.01" min="0" name="hours_used" class="form-control form-control-sm" placeholder="{{ __('Heures') }}" value="{{ old('hours_used', $editing?->hours_used ?? 0) }}"></div>
    <div class="col-md-1">
        <select name="status" class="form-control form-control-sm">
            <option value="active" @selected(old('status', $editing?->status ?? 'active') === 'active')>{{ __('Affecté') }}</option>
            <option value="returned" @selected(old('status', $editing?->status) === 'returned')>{{ __('Rendu') }}</option>
        </select>
    </div>
    <div class="col-md-1"><button class="btn btn-sm btn-info w-100"><i class="ti {{ $editing ? 'ti-device-floppy' : 'ti-plus' }}"></i></button></div>
</form>
@endcan

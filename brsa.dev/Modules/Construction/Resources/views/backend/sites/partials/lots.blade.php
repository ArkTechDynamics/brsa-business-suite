@php $editing = $lots->firstWhere('id', (int) request('edit')); @endphp
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('Code') }}</th><th>{{ __('Lot') }}</th><th>{{ __('Responsable') }}</th>
            <th class="text-end">{{ __('Budget') }}</th><th class="text-end">{{ __('Poids') }}</th>
            <th>{{ __('Statut') }}</th><th class="text-end">{{ __('Action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($lots as $lot)
            <tr>
                <td class="fw-semibold">{{ $lot->code }}</td>
                <td>{{ $lot->name }}@if($lot->description)<div class="text-muted small">{{ \Illuminate\Support\Str::limit($lot->description, 80) }}</div>@endif</td>
                <td>{{ $lot->responsible?->name ?: '—' }}</td>
                <td class="text-end">{{ number_format((float) $lot->budget_amount, 0, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $lot->weight, 2, ',', ' ') }} %</td>
                <td><span class="badge bg-light text-dark">{{ $lotStatuses[$lot->status] ?? $lot->status }}</span></td>
                <td class="text-end">
                    @can('construction-lot-manage')
                    <a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'lots', 'edit' => $lot->id]) }}#lots" class="btn btn-sm btn-outline-secondary"><i class="ti ti-edit"></i></a>
                    <form action="{{ route('construction.lots.destroy', $lot) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer ce lot ?') }}')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                    </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted text-center">{{ __('Aucun lot enregistré.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@can('construction-lot-manage')
<form method="POST" action="{{ $editing ? route('construction.lots.update', $editing) : route('construction.lots.store', $site) }}" class="row g-2 border-top pt-3">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="col-12"><strong class="small">{{ $editing ? __('Modifier le lot') . ' · ' . $editing->code : __('Ajouter un lot') }}</strong></div>
    <div class="col-md-2"><input type="text" name="code" required class="form-control form-control-sm" placeholder="{{ __('Code') }} *" value="{{ old('code', $editing?->code) }}"></div>
    <div class="col-md-3"><input type="text" name="name" required class="form-control form-control-sm" placeholder="{{ __('Nom du lot') }} *" value="{{ old('name', $editing?->name) }}"></div>
    <div class="col-md-2"><input type="number" step="0.01" min="0" name="budget_amount" class="form-control form-control-sm" placeholder="{{ __('Budget') }}" value="{{ old('budget_amount', $editing?->budget_amount ?? 0) }}"></div>
    <div class="col-md-1"><input type="number" step="0.01" min="0" max="100" name="weight" class="form-control form-control-sm" placeholder="{{ __('Poids %') }}" value="{{ old('weight', $editing?->weight) }}"></div>
    <div class="col-md-2">
        <select name="responsible_id" class="form-control form-control-sm">
            <option value="">{{ __('Responsable') }}</option>
            @foreach($users as $user)
                <option value="{{ $user->id }}" @selected((int) old('responsible_id', $editing?->responsible_id) === (int) $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-1">
        <select name="status" class="form-control form-control-sm">
            @foreach($lotStatuses as $key => $label)
                <option value="{{ $key }}" @selected(old('status', $editing?->status ?? 'active') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-1"><button class="btn btn-sm btn-info w-100"><i class="ti {{ $editing ? 'ti-device-floppy' : 'ti-plus' }}"></i></button></div>
    <div class="col-md-4"><input type="text" name="description" class="form-control form-control-sm" placeholder="{{ __('Description') }}" value="{{ old('description', $editing?->description) }}"></div>
    @if($editing)
    <div class="col-md-2"><a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'lots']) }}#lots" class="btn btn-sm btn-light w-100">{{ __('Annuler') }}</a></div>
    @endif
</form>
@endcan

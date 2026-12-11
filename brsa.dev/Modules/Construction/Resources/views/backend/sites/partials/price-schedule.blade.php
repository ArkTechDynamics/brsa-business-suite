@php $editing = $bpuItems->firstWhere('id', (int) request('edit')); @endphp
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('Code') }}</th><th>{{ __('Désignation') }}</th><th>{{ __('Lot') }}</th>
            <th>{{ __('Unité') }}</th><th class="text-end">{{ __('Qté') }}</th>
            <th class="text-end">{{ __('Prix unitaire') }}</th><th class="text-end">{{ __('Total') }}</th>
            <th>{{ __('Actif') }}</th><th class="text-end">{{ __('Action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($bpuItems as $item)
            <tr>
                <td class="fw-semibold">{{ $item->item_code }}</td>
                <td>{{ $item->designation }}</td>
                <td>{{ $item->lot?->code ?: '—' }}</td>
                <td>{{ $units[$item->unit] ?? $item->unit }}</td>
                <td class="text-end">{{ number_format((float) $item->quantity, 3, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $item->unit_price, 0, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $item->total_price, 0, ',', ' ') }}</td>
                <td>{!! $item->is_active ? '<span class="badge bg-success">Oui</span>' : '<span class="badge bg-secondary">Non</span>' !!}</td>
                <td class="text-end">
                    @can('construction-lot-manage')
                    <a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'bpu', 'edit' => $item->id]) }}#bpu" class="btn btn-sm btn-outline-secondary"><i class="ti ti-edit"></i></a>
                    <form action="{{ route('construction.price-schedule.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer ce poste ?') }}')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                    </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-muted text-center">{{ __('Aucun poste au bordereau.') }}</td></tr>
        @endforelse
        </tbody>
        <tfoot>
            <tr class="fw-semibold">
                <td colspan="6">{{ __('Total BPU') }}</td>
                <td class="text-end">{{ number_format((float) $bpuItems->sum('total_price'), 0, ',', ' ') }}</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>
</div>

@can('construction-lot-manage')
<form method="POST" action="{{ $editing ? route('construction.price-schedule.update', $editing) : route('construction.price-schedule.store', $site) }}" class="row g-2 border-top pt-3">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="col-12"><strong class="small">{{ $editing ? __('Modifier le poste') . ' · ' . $editing->item_code : __('Ajouter un poste au BPU') }}</strong></div>
    <div class="col-md-2"><input type="text" name="item_code" required class="form-control form-control-sm" placeholder="{{ __('Code poste') }} *" value="{{ old('item_code', $editing?->item_code) }}"></div>
    <div class="col-md-3"><input type="text" name="designation" required class="form-control form-control-sm" placeholder="{{ __('Désignation') }} *" value="{{ old('designation', $editing?->designation) }}"></div>
    <div class="col-md-2">
        <select name="lot_id" class="form-control form-control-sm">
            <option value="">{{ __('Lot') }}</option>
            @foreach($lots as $lot)
                <option value="{{ $lot->id }}" @selected((int) old('lot_id', $editing?->lot_id) === (int) $lot->id)>{{ $lot->code }} · {{ $lot->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-1">
        <select name="unit" class="form-control form-control-sm">
            @foreach($units as $key => $label)
                <option value="{{ $key }}" @selected(old('unit', $editing?->unit ?? 'u') === $key)>{{ $key }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-1"><input type="number" step="0.001" min="0" name="quantity" required class="form-control form-control-sm" placeholder="{{ __('Qté') }}" value="{{ old('quantity', $editing?->quantity ?? 0) }}"></div>
    <div class="col-md-1"><input type="number" step="0.01" min="0" name="unit_price" required class="form-control form-control-sm" placeholder="{{ __('P.U.') }}" value="{{ old('unit_price', $editing?->unit_price ?? 0) }}"></div>
    <div class="col-md-1">
        <input type="hidden" name="is_active" value="0">
        <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="bpu-active" @checked((bool) old('is_active', $editing?->is_active ?? true))><label class="form-check-label small" for="bpu-active">{{ __('Actif') }}</label></div>
    </div>
    <div class="col-md-1"><button class="btn btn-sm btn-info w-100"><i class="ti {{ $editing ? 'ti-device-floppy' : 'ti-plus' }}"></i></button></div>
    @if($editing)
    <div class="col-md-2"><a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'bpu']) }}#bpu" class="btn btn-sm btn-light w-100">{{ __('Annuler') }}</a></div>
    @endif
</form>
@endcan

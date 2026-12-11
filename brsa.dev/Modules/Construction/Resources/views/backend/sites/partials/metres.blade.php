@php $editing = $site->metreLines->firstWhere('id', (int) request('edit')); @endphp
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('Désignation') }}</th><th>{{ __('Type') }}</th><th>{{ __('Lot / BPU') }}</th>
            <th>{{ __('Unité') }}</th><th class="text-end">{{ __('Qté') }}</th>
            <th class="text-end">{{ __('Coût unitaire') }}</th><th class="text-end">{{ __('Total') }}</th>
            <th class="text-end">{{ __('Action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($site->metreLines as $line)
            <tr>
                <td>{{ $line->designation }}</td>
                <td><span class="badge bg-light text-dark">{{ $metreTypes[$line->type] ?? $line->type }}</span></td>
                <td class="small">{{ $line->lot?->code ?: '—' }}{{ $line->priceScheduleItem ? ' · ' . $line->priceScheduleItem->item_code : '' }}</td>
                <td>{{ $units[$line->unit] ?? $line->unit }}</td>
                <td class="text-end">{{ number_format((float) $line->quantity, 3, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $line->unit_cost, 0, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $line->total_cost, 0, ',', ' ') }}</td>
                <td class="text-end">
                    @can('construction-metre-manage')
                    <a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'metres', 'edit' => $line->id]) }}#metres" class="btn btn-sm btn-outline-secondary"><i class="ti ti-edit"></i></a>
                    <form action="{{ route('construction.metres.destroy', $line) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Supprimer cette ligne ?') }}')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                    </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-muted text-center">{{ __('Aucun métré enregistré.') }}</td></tr>
        @endforelse
        </tbody>
        <tfoot>
            <tr class="fw-semibold">
                <td colspan="6">{{ __('Total métrés') }}</td>
                <td class="text-end">{{ number_format((float) $site->metreLines->sum('total_cost'), 0, ',', ' ') }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>

@can('construction-metre-manage')
<form method="POST" action="{{ $editing ? route('construction.metres.update', $editing) : route('construction.metres.store', $site) }}" class="row g-2 border-top pt-3">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="col-12"><strong class="small">{{ $editing ? __('Modifier le métré') : __('Ajouter un métré estimatif') }}</strong></div>
    <div class="col-md-3"><input type="text" name="designation" required class="form-control form-control-sm" placeholder="{{ __('Désignation') }} *" value="{{ old('designation', $editing?->designation) }}"></div>
    <div class="col-md-2">
        <select name="lot_id" class="form-control form-control-sm">
            <option value="">{{ __('Lot') }}</option>
            @foreach($lots as $lot)
                <option value="{{ $lot->id }}" @selected((int) old('lot_id', $editing?->lot_id) === (int) $lot->id)>{{ $lot->code }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="price_schedule_item_id" class="form-control form-control-sm">
            <option value="">{{ __('Poste BPU') }}</option>
            @foreach($bpuItems as $item)
                <option value="{{ $item->id }}" @selected((int) old('price_schedule_item_id', $editing?->price_schedule_item_id) === (int) $item->id)>{{ $item->item_code }} · {{ $item->designation }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-1">
        <select name="type" class="form-control form-control-sm">
            @foreach($metreTypes as $key => $label)
                <option value="{{ $key }}" @selected(old('type', $editing?->type ?? 'material') === $key)>{{ $label }}</option>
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
    <div class="col-md-1"><input type="number" step="0.01" min="0" name="unit_cost" required class="form-control form-control-sm" placeholder="{{ __('Coût U.') }}" value="{{ old('unit_cost', $editing?->unit_cost ?? 0) }}"></div>
    <div class="col-md-1"><button class="btn btn-sm btn-info w-100"><i class="ti {{ $editing ? 'ti-device-floppy' : 'ti-plus' }}"></i></button></div>
    <div class="col-md-4"><input type="text" name="notes" class="form-control form-control-sm" placeholder="{{ __('Notes') }}" value="{{ old('notes', $editing?->notes) }}"></div>
    @if($editing)
    <div class="col-md-2"><a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'metres']) }}#metres" class="btn btn-sm btn-light w-100">{{ __('Annuler') }}</a></div>
    @endif
</form>
@endcan

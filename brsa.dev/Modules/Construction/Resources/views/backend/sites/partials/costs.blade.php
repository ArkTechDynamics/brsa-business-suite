@php $costs = $site->costs; @endphp
<div class="row g-2 mb-3">
    @foreach($costTypes as $key => $label)
        <div class="col-md-3">
            <div class="border rounded p-2">
                <div class="text-muted small">{{ $label }}</div>
                <div class="fw-semibold">{{ number_format((float) $costs->where('cost_type', $key)->sum('amount'), 0, ',', ' ') }} FCFA</div>
            </div>
        </div>
    @endforeach
</div>

<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('Date') }}</th><th>{{ __('Libellé') }}</th><th>{{ __('Type') }}</th><th>{{ __('Source') }}</th>
            <th>{{ __('Fournisseur') }}</th><th class="text-end">{{ __('Montant') }}</th><th class="text-end">{{ __('Action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($costs as $cost)
            <tr>
                <td>{{ $cost->cost_date?->format('d/m/Y') }}</td>
                <td>{{ $cost->label }}</td>
                <td><span class="badge bg-light text-dark">{{ $costTypes[$cost->cost_type] ?? $cost->cost_type }}</span></td>
                <td class="small">{{ $costSourceTypes[$cost->source_type] ?? $cost->source_type }}{{ $cost->source_id ? ' #' . $cost->source_id : '' }}</td>
                <td>{{ $cost->supplier?->company_name ?: $cost->supplier?->name ?: '—' }}</td>
                <td class="text-end">{{ number_format((float) $cost->amount, 0, ',', ' ') }}</td>
                <td class="text-end">
                    @can('construction-cost-manage')
                    <form action="{{ route('construction.costs.destroy', $cost) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer ce coût ?') }}')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                    </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted text-center">{{ __('Aucun coût enregistré.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@can('construction-cost-manage')
<form method="POST" action="{{ route('construction.costs.store', $site) }}" class="row g-2 border-top pt-3">
    @csrf
    <div class="col-12"><strong class="small">{{ __('Enregistrer un coût') }}</strong></div>
    <div class="col-md-2"><input type="date" name="cost_date" required class="form-control form-control-sm" value="{{ old('cost_date', now()->toDateString()) }}"></div>
    <div class="col-md-3"><input type="text" name="label" required class="form-control form-control-sm" placeholder="{{ __('Libellé') }} *" value="{{ old('label') }}"></div>
    <div class="col-md-1">
        <select name="cost_type" class="form-control form-control-sm">
            @foreach($costTypes as $key => $label)<option value="{{ $key }}" @selected(old('cost_type') === $key)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="source_type" class="form-control form-control-sm">
            @foreach($costSourceTypes as $key => $label)<option value="{{ $key }}" @selected(old('source_type') === $key)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-1"><input type="number" min="0" name="source_id" class="form-control form-control-sm" placeholder="{{ __('ID source') }}" value="{{ old('source_id') }}"></div>
    <div class="col-md-1"><input type="number" step="0.01" min="0" name="amount" required class="form-control form-control-sm" placeholder="{{ __('Montant') }}" value="{{ old('amount') }}"></div>
    <div class="col-md-1">
        <select name="supplier_id" class="form-control form-control-sm">
            <option value="">{{ __('Fourn.') }}</option>
            @foreach($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((int) old('supplier_id') === (int) $supplier->id)>{{ $supplier->company_name ?: $supplier->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-1"><button class="btn btn-sm btn-info w-100"><i class="ti ti-plus"></i></button></div>
</form>
@endcan

@php $editing = $site->subcontracts->firstWhere('id', (int) request('edit')); @endphp
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('N°') }}</th><th>{{ __('Objet') }}</th><th>{{ __('Sous-traitant') }}</th><th>{{ __('Lot') }}</th>
            <th class="text-end">{{ __('Montant') }}</th><th class="text-end">{{ __('Retenue') }}</th>
            <th>{{ __('Période') }}</th><th>{{ __('Statut') }}</th><th class="text-end">{{ __('Action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($site->subcontracts as $subcontract)
            <tr>
                <td class="fw-semibold">{{ $subcontract->subcontract_no }}</td>
                <td>{{ $subcontract->title }}</td>
                <td>{{ $subcontract->supplier?->company_name ?: $subcontract->supplier?->name ?: '—' }}</td>
                <td>{{ $subcontract->lot?->code ?: '—' }}</td>
                <td class="text-end">{{ number_format((float) $subcontract->amount, 0, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $subcontract->retention_rate, 2, ',', ' ') }} %</td>
                <td class="small">{{ $subcontract->start_date?->format('d/m/Y') ?: '—' }} → {{ $subcontract->end_date?->format('d/m/Y') ?: '—' }}</td>
                <td><span class="badge bg-{{ $subcontract->status?->color() ?? 'secondary' }}">{{ $subcontract->statusLabel() }}</span></td>
                <td class="text-end">
                    @can('construction-subcontract-manage')
                    <a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'subcontracts', 'edit' => $subcontract->id]) }}#subcontracts" class="btn btn-sm btn-outline-secondary"><i class="ti ti-edit"></i></a>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-muted text-center">{{ __('Aucun contrat de sous-traitance.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@can('construction-subcontract-manage')
<form method="POST" action="{{ $editing ? route('construction.subcontracts.update', $editing) : route('construction.subcontracts.store', $site) }}" class="row g-2 border-top pt-3">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="col-12"><strong class="small">{{ $editing ? __('Modifier la sous-traitance') . ' · ' . $editing->subcontract_no : __('Nouveau contrat de sous-traitance') }}</strong></div>
    <div class="col-md-2">
        <select name="supplier_id" class="form-control form-control-sm">
            <option value="">{{ __('Sous-traitant') }}</option>
            @foreach($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((int) old('supplier_id', $editing?->supplier_id) === (int) $supplier->id)>{{ $supplier->company_name ?: $supplier->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="lot_id" class="form-control form-control-sm">
            <option value="">{{ __('Lot') }}</option>
            @foreach($lots as $lot)
                <option value="{{ $lot->id }}" @selected((int) old('lot_id', $editing?->lot_id) === (int) $lot->id)>{{ $lot->code }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3"><input type="text" name="title" required class="form-control form-control-sm" placeholder="{{ __('Objet') }} *" value="{{ old('title', $editing?->title) }}"></div>
    <div class="col-md-2"><input type="number" step="0.01" min="0" name="amount" required class="form-control form-control-sm" placeholder="{{ __('Montant') }}" value="{{ old('amount', $editing?->amount ?? 0) }}"></div>
    <div class="col-md-1"><input type="number" step="0.01" min="0" max="100" name="retention_rate" class="form-control form-control-sm" placeholder="{{ __('Ret. %') }}" value="{{ old('retention_rate', $editing?->retention_rate ?? 5) }}"></div>
    <div class="col-md-1"><input type="number" step="0.01" min="0" name="advance_amount" class="form-control form-control-sm" placeholder="{{ __('Avance') }}" value="{{ old('advance_amount', $editing?->advance_amount ?? 0) }}"></div>
    <div class="col-md-1">
        <select name="status" class="form-control form-control-sm">
            @foreach($subcontractStatuses as $key => $label)
                <option value="{{ $key }}" @selected(old('status', $editing?->status?->value ?? 'draft') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="start_date" class="form-control form-control-sm" value="{{ old('start_date', $editing?->start_date?->format('Y-m-d')) }}"></div>
    <div class="col-md-2"><input type="date" name="end_date" class="form-control form-control-sm" value="{{ old('end_date', $editing?->end_date?->format('Y-m-d')) }}"></div>
    <div class="col-md-1"><button class="btn btn-sm btn-info w-100"><i class="ti {{ $editing ? 'ti-device-floppy' : 'ti-plus' }}"></i></button></div>
</form>
@endcan

@php
    $contract = $site->contract;
    $contractStatuses = config('construction.contract_statuses');
@endphp
<div class="card mb-0">
    <div class="card-header"><strong>{{ __('Contrat / marché') }}</strong>
        @if($contract)
            <span class="badge bg-light text-dark">{{ $contract->contract_no }}</span>
            <span class="badge bg-secondary">{{ $contractStatuses[$contract->status] ?? $contract->status }}</span>
        @endif
    </div>
    <div class="card-body">
        @can('construction-contract-manage')
        <form method="POST" action="{{ $contract ? route('construction.contracts.update', $contract) : route('construction.contracts.store', $site) }}" class="row g-2">
            @csrf
            @if($contract) @method('PUT') @endif
            <div class="col-md-3">
                <label class="form-label">{{ __('N° contrat') }}</label>
                <input type="text" name="contract_no" class="form-control form-control-sm" value="{{ old('contract_no', $contract?->contract_no) }}" placeholder="{{ __('Généré si vide') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('Type') }} *</label>
                <select name="contract_type" class="form-control form-control-sm" required>
                    @foreach($contractTypes as $key => $label)
                        <option value="{{ $key }}" @selected(old('contract_type', $contract?->contract_type ?? 'lump_sum') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('Montant') }} *</label>
                <input type="number" step="0.01" min="0" name="amount" required class="form-control form-control-sm" value="{{ old('amount', $contract?->amount ?? $site->contract_amount) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('Statut') }} *</label>
                <select name="status" class="form-control form-control-sm" required>
                    @foreach($contractStatuses as $key => $label)
                        <option value="{{ $key }}" @selected(old('status', $contract?->status ?? 'draft') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('Date de signature') }}</label>
                <input type="date" name="signed_at" class="form-control form-control-sm" value="{{ old('signed_at', $contract?->signed_at?->format('Y-m-d')) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('Client') }}</label>
                <input type="number" name="client_id" class="form-control form-control-sm" value="{{ old('client_id', $contract?->client_id ?? $site->customer_id) }}" placeholder="{{ __('ID client') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('Retenue (%)') }}</label>
                <input type="number" step="0.01" min="0" max="100" name="retention_rate" class="form-control form-control-sm" value="{{ old('retention_rate', $contract?->retention_rate ?? $site->retention_rate) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('Avance') }}</label>
                <input type="number" step="0.01" min="0" name="advance_amount" class="form-control form-control-sm" value="{{ old('advance_amount', $contract?->advance_amount ?? 0) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label d-block">{{ __('TVA applicable') }}</label>
                <input type="hidden" name="vat_applicable" value="0">
                <input type="checkbox" name="vat_applicable" value="1" @checked((bool) old('vat_applicable', $contract?->vat_applicable ?? true))>
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('Notes') }}</label>
                <input type="text" name="notes" class="form-control form-control-sm" value="{{ old('notes', $contract?->notes) }}">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-sm btn-info w-100"><i class="ti ti-device-floppy"></i> {{ $contract ? __('Mettre à jour') : __('Enregistrer') }}</button>
            </div>
        </form>
        @else
        <div class="row g-2 small">
            <div class="col-md-4"><span class="text-muted">{{ __('N° contrat') }}</span><div class="fw-semibold">{{ $contract?->contract_no ?: '—' }}</div></div>
            <div class="col-md-4"><span class="text-muted">{{ __('Type') }}</span><div class="fw-semibold">{{ $contract ? ($contractTypes[$contract->contract_type] ?? $contract->contract_type) : '—' }}</div></div>
            <div class="col-md-4"><span class="text-muted">{{ __('Montant') }}</span><div class="fw-semibold">{{ number_format((float) ($contract?->amount ?? 0), 0, ',', ' ') }} FCFA</div></div>
        </div>
        @endcan
    </div>
</div>

<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('Code') }}</th><th>{{ __('Objet') }}</th><th class="text-end">{{ __('Écart montant') }}</th>
            <th class="text-end">{{ __('Délai (j)') }}</th><th>{{ __('Statut') }}</th><th>{{ __('Approuvé le') }}</th><th class="text-end">{{ __('Action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($site->variationOrders as $order)
            <tr>
                <td class="fw-semibold">{{ $order->code }}</td>
                <td>{{ $order->title }}</td>
                <td class="text-end {{ (float) $order->amount_delta < 0 ? 'text-danger' : 'text-success' }}">{{ number_format((float) $order->amount_delta, 0, ',', ' ') }}</td>
                <td class="text-end">{{ (int) $order->time_extension_days }}</td>
                <td><span class="badge bg-{{ $order->status?->color() ?? 'secondary' }}">{{ $order->statusLabel() }}</span></td>
                <td class="small">{{ $order->approved_at?->format('d/m/Y H:i') ?: '—' }}</td>
                <td class="text-end">
                    @can('construction-variation-order-manage')
                    @if($order->getRawOriginal('status') === 'submitted')
                    <form action="{{ route('construction.variation-orders.approve', $order) }}" method="POST">
                        @csrf
                        <button class="btn btn-sm btn-outline-success">{{ __('Approuver') }}</button>
                    </form>
                    @endif
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted text-center">{{ __('Aucun avenant.') }}</td></tr>
        @endforelse
        </tbody>
        <tfoot>
            <tr class="fw-semibold">
                <td colspan="2">{{ __('Plafond contractuel') }}</td>
                <td class="text-end">{{ number_format($site->contractCeiling(), 0, ',', ' ') }}</td>
                <td colspan="4"></td>
            </tr>
        </tfoot>
    </table>
</div>

@can('construction-variation-order-manage')
<form method="POST" action="{{ route('construction.variation-orders.store', $site) }}" class="row g-2 border-top pt-3">
    @csrf
    <div class="col-12"><strong class="small">{{ __('Nouvel avenant') }}</strong></div>
    <div class="col-md-4"><input type="text" name="title" required class="form-control form-control-sm" placeholder="{{ __('Objet de l\'avenant') }} *" value="{{ old('title') }}"></div>
    <div class="col-md-2"><input type="number" step="0.01" name="amount_delta" required class="form-control form-control-sm" placeholder="{{ __('Écart montant (+/-)') }}" value="{{ old('amount_delta', 0) }}"></div>
    <div class="col-md-1"><input type="number" min="0" name="time_extension_days" class="form-control form-control-sm" placeholder="{{ __('Délai j') }}" value="{{ old('time_extension_days', 0) }}"></div>
    <div class="col-md-2">
        <select name="status" class="form-control form-control-sm">
            <option value="draft" @selected(old('status') === 'draft')>{{ __('Brouillon') }}</option>
            <option value="submitted" @selected(old('status') === 'submitted')>{{ __('Soumis') }}</option>
        </select>
    </div>
    <div class="col-md-2"><input type="text" name="description" class="form-control form-control-sm" placeholder="{{ __('Description') }}" value="{{ old('description') }}"></div>
    <div class="col-md-1"><button class="btn btn-sm btn-info w-100"><i class="ti ti-plus"></i></button></div>
</form>
@endcan

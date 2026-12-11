@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-receipt"></i> {{ __('Nouvelle situation') }} · {{ $site->code }}</h4>
            <div class="text-muted">{{ __('Situation n°') }} {{ $draft->statement_no }} · {{ __('cumul antérieur') }} : {{ number_format((float) $draft->previous_cumulative_amount, 0, ',', ' ') }} FCFA</div>
        </div>
        <a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'statements']) }}" class="btn btn-light">{{ __('Retour au chantier') }}</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @if($items === [] || collect($items)->isEmpty())
        <div class="alert alert-warning">
            {{ __('Aucun poste BPU actif sur ce chantier. Renseignez d\'abord le bordereau des prix.') }}
            @can('construction-lot-manage')
            <a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'bpu']) }}">{{ __('Saisir le BPU') }}</a>
            @endcan
        </div>
    @endif

    <form method="POST" action="{{ route('construction.statements.store', $site) }}" id="statement-form">
        @csrf

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Période et paramètres') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-2">
                    <label class="form-label">{{ __('Début de période') }} *</label>
                    <input type="date" name="period_start" required class="form-control" value="{{ old('period_start', $draft->period_start?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Fin de période') }} *</label>
                    <input type="date" name="period_end" required class="form-control" value="{{ old('period_end', $draft->period_end?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Date de la situation') }}</label>
                    <input type="date" name="statement_date" class="form-control" value="{{ old('statement_date', $draft->statement_date?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Taux TVA (%)') }}</label>
                    <input type="number" step="0.01" min="0" max="100" name="vat_rate" id="vat-rate" class="form-control" value="{{ old('vat_rate', $draft->vat_rate) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Autres déductions') }}</label>
                    <input type="number" step="0.01" min="0" name="other_deductions" id="other-deductions" class="form-control" value="{{ old('other_deductions', 0) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Retenue / Avance') }}</label>
                    <div class="form-control-plaintext small">{{ number_format((float) $site->retention_rate, 2, ',', ' ') }} % / {{ number_format((float) $site->advance_rate, 2, ',', ' ') }} %</div>
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Notes') }}</label>
                    <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Lignes de travaux (quantités de la période)') }}</strong></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr>
                            <th>{{ __('Poste') }}</th><th>{{ __('Désignation') }}</th><th>{{ __('Lot') }}</th>
                            <th>{{ __('Unité') }}</th><th class="text-end">{{ __('Qté BPU') }}</th>
                            <th class="text-end">{{ __('Déjà certifié') }}</th><th class="text-end">{{ __('Reste') }}</th>
                            <th style="min-width:130px">{{ __('Qté période') }}</th>
                            <th class="text-end">{{ __('P.U.') }}</th>
                            <th class="text-end">{{ __('Montant') }}</th>
                        </tr></thead>
                        <tbody>
                        @foreach($items as $row)
                            @php $item = $row['item']; @endphp
                            <tr>
                                <td class="fw-semibold">{{ $item->item_code }}</td>
                                <td>{{ $item->designation }}</td>
                                <td>{{ $item->lot?->code ?: '—' }}</td>
                                <td>{{ config('construction.units.' . $item->unit, $item->unit) }}</td>
                                <td class="text-end">{{ number_format((float) $item->quantity, 3, ',', ' ') }}</td>
                                <td class="text-end">{{ number_format($row['previous'], 3, ',', ' ') }}</td>
                                <td class="text-end">{{ number_format($row['remaining'], 3, ',', ' ') }}</td>
                                <td>
                                    <input type="number" step="0.001" min="0" name="items[{{ $item->id }}]"
                                           class="form-control form-control-sm statement-qty"
                                           data-price="{{ (float) $item->unit_price }}"
                                           value="{{ old('items.' . $item->id, 0) }}">
                                </td>
                                <td class="text-end">{{ number_format((float) $item->unit_price, 0, ',', ' ') }}</td>
                                <td class="text-end line-amount">0</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body row g-2 small">
                <div class="col-md-3 d-flex justify-content-between"><span class="text-muted">{{ __('Travaux HT') }}</span><strong id="preview-current">0</strong></div>
                <div class="col-md-3 d-flex justify-content-between"><span class="text-muted">{{ __('Cumul HT') }}</span><strong id="preview-cumulative">0</strong></div>
                <div class="col-md-3 d-flex justify-content-between"><span class="text-muted">{{ __('Retenue de garantie') }}</span><strong id="preview-retention">0</strong></div>
                <div class="col-md-3 d-flex justify-content-between"><span class="text-muted">{{ __('TVA') }}</span><strong id="preview-vat">0</strong></div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ __('Enregistrer le brouillon') }}</button>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var retentionRate = {{ (float) $site->retention_rate }};
    var previousCumulative = {{ (float) $draft->previous_cumulative_amount }};
    var fmt = function (value) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(value); };

    function refresh() {
        var current = 0;
        document.querySelectorAll('.statement-qty').forEach(function (input) {
            var price = parseFloat(input.dataset.price || '0');
            var qty = parseFloat(input.value || '0');
            var amount = price * qty;
            current += amount;
            input.closest('tr').querySelector('.line-amount').textContent = fmt(amount);
        });
        var vatRate = parseFloat(document.getElementById('vat-rate').value || '0');
        var other = parseFloat(document.getElementById('other-deductions').value || '0');
        var retention = current * retentionRate / 100;
        var vat = Math.max(0, current - other) * vatRate / 100;
        document.getElementById('preview-current').textContent = fmt(current);
        document.getElementById('preview-cumulative').textContent = fmt(previousCumulative + current);
        document.getElementById('preview-retention').textContent = fmt(retention);
        document.getElementById('preview-vat').textContent = fmt(vat);
    }

    document.querySelectorAll('.statement-qty, #vat-rate, #other-deductions').forEach(function (el) {
        el.addEventListener('input', refresh);
    });
    refresh();
})();
</script>
@endpush

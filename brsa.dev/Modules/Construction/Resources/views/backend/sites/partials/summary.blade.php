<div class="row g-3">
    <div class="col-md-6">
        <h6 class="text-muted">{{ __('Lots du chantier') }}</h6>
        <table class="table table-sm align-middle">
            <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Lot') }}</th><th class="text-end">{{ __('Budget') }}</th><th class="text-end">{{ __('Poids') }}</th></tr></thead>
            <tbody>
            @forelse($site->lots as $lot)
                <tr>
                    <td>{{ $lot->code }}</td>
                    <td>{{ $lot->name }}</td>
                    <td class="text-end">{{ number_format((float) $lot->budget_amount, 0, ',', ' ') }}</td>
                    <td class="text-end">{{ number_format((float) $lot->weight, 2, ',', ' ') }} %</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-muted text-center">{{ __('Aucun lot défini.') }}</td></tr>
            @endforelse
            </tbody>
            <tfoot>
                <tr class="fw-semibold">
                    <td colspan="2">{{ __('Total') }}</td>
                    <td class="text-end">{{ number_format((float) $site->lots->sum('budget_amount'), 0, ',', ' ') }}</td>
                    <td class="text-end">{{ number_format((float) $site->lots->sum('weight'), 2, ',', ' ') }} %</td>
                </tr>
            </tfoot>
        </table>
    </div>
    <div class="col-md-6">
        <h6 class="text-muted">{{ __('Avancement des phases') }}</h6>
        <table class="table table-sm align-middle">
            <thead><tr><th>{{ __('Phase') }}</th><th style="min-width:120px">{{ __('Avancement') }}</th><th>{{ __('Statut') }}</th></tr></thead>
            <tbody>
            @forelse($site->phases as $phase)
                <tr>
                    <td>{{ $phase->name }}</td>
                    <td>
                        <div class="progress" style="height:6px"><div class="progress-bar" style="width: {{ min(100, (float) $phase->progress_percent) }}%"></div></div>
                        <small class="text-muted">{{ number_format((float) $phase->progress_percent, 1, ',', ' ') }} %</small>
                    </td>
                    <td><span class="badge bg-{{ $phase->status?->color() ?? 'secondary' }}">{{ $phase->statusLabel() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-muted text-center">{{ __('Aucune phase planifiée.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="col-12">
        <h6 class="text-muted">{{ __('Dernières situations') }}</h6>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>{{ __('Référence') }}</th><th>{{ __('N°') }}</th><th>{{ __('Période') }}</th><th class="text-end">{{ __('Montant HT') }}</th><th class="text-end">{{ __('Net à payer') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                <tbody>
                @forelse($site->statements->sortByDesc('statement_no')->take(5) as $statement)
                    <tr>
                        <td><a href="{{ route('construction.statements.show', $statement) }}">{{ $statement->code }}</a></td>
                        <td>{{ $statement->statement_no }}</td>
                        <td>{{ $statement->period_start?->format('d/m/Y') }} → {{ $statement->period_end?->format('d/m/Y') }}</td>
                        <td class="text-end">{{ number_format((float) $statement->current_amount, 0, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format((float) $statement->total_due, 0, ',', ' ') }}</td>
                        <td><span class="badge bg-{{ $statement->status?->color() ?? 'secondary' }}">{{ $statement->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center">{{ __('Aucune situation.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

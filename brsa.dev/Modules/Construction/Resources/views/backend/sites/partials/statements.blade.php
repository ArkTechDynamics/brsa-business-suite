@can('construction-statement-create')
<a href="{{ route('construction.statements.create', $site) }}" class="btn btn-sm btn-info mb-3"><i class="ti ti-plus"></i> {{ __('Nouvelle situation') }}</a>
@endcan
<div class="table-responsive">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('Référence') }}</th><th>{{ __('N°') }}</th><th>{{ __('Période') }}</th>
            <th class="text-end">{{ __('Travaux HT') }}</th><th class="text-end">{{ __('Cumul HT') }}</th>
            <th class="text-end">{{ __('Retenue') }}</th><th class="text-end">{{ __('Avance') }}</th>
            <th class="text-end">{{ __('TVA') }}</th><th class="text-end">{{ __('Net à payer') }}</th>
            <th>{{ __('Statut') }}</th><th class="text-end">{{ __('Action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($site->statements as $statement)
            <tr>
                <td><a href="{{ route('construction.statements.show', $statement) }}" class="fw-semibold">{{ $statement->code }}</a></td>
                <td>{{ $statement->statement_no }}</td>
                <td class="small">{{ $statement->period_start?->format('d/m/Y') }} → {{ $statement->period_end?->format('d/m/Y') }}</td>
                <td class="text-end">{{ number_format((float) $statement->current_amount, 0, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $statement->cumulative_amount, 0, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $statement->retention_amount, 0, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $statement->advance_deduction, 0, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $statement->vat_amount, 0, ',', ' ') }}</td>
                <td class="text-end fw-semibold">{{ number_format((float) $statement->total_due, 0, ',', ' ') }}</td>
                <td><span class="badge bg-{{ $statement->status?->color() ?? 'secondary' }}">{{ $statement->statusLabel() }}</span></td>
                <td class="text-end">
                    <a href="{{ route('construction.statements.show', $statement) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-eye"></i></a>
                </td>
            </tr>
        @empty
            <tr><td colspan="11" class="text-muted text-center">{{ __('Aucune situation de travaux.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

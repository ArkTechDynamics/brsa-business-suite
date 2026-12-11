@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-user-check"></i> {{ $tenant->code }} · {{ $tenant->displayName() }}</h4>
            <div class="text-muted">
                {{ config('realestate.tenant_types.' . $tenant->tenant_type, $tenant->tenant_type) }}
                · <span class="badge bg-{{ $tenant->status === 'active' ? 'success' : ($tenant->status === 'blacklisted' ? 'danger' : 'secondary') }}">{{ $tenant->statusLabel() }}</span>
            </div>
        </div>
        <div class="d-flex gap-2">
            @can('realestate-tenant-manage')
            <a href="{{ route('realestate.tenants.edit', $tenant) }}" class="btn btn-outline-secondary"><i class="ti ti-edit"></i> {{ __('Modifier') }}</a>
            @endcan
            <a href="{{ route('realestate.tenants.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
        </div>
    </div>

    @include('realestate::backend.partials.alerts')

    @if($tenant->isBlacklisted())
        <div class="alert alert-danger">{{ __('Locataire en liste noire : un nouveau bail nécessite la validation de la direction.') }}</div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Fiche locataire') }}</strong></div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Téléphone') }}</span><span class="fw-semibold">{{ $tenant->phone }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('E-mail') }}</span><span>{{ $tenant->email ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Pièce d\'identité') }}</span><span>{{ $tenant->id_number ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('NINEA') }}</span><span>{{ $tenant->tax_id ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Compte client') }}</span><span>{{ $tenant->customer?->name ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">{{ __('Adresse') }}</span><span>{{ $tenant->address ?: '—' }}</span></div>
                    @if($tenant->notes)
                    <hr>
                    <div class="text-muted">{{ __('Notes') }}</div>
                    <div>{{ $tenant->notes }}</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><strong>{{ __('Baux du locataire') }}</strong></div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>{{ __('Bail') }}</th><th>{{ __('Lot') }}</th><th>{{ __('Période') }}</th><th class="text-end">{{ __('Loyer') }}</th><th>{{ __('Statut') }}</th></tr></thead>
                        <tbody>
                        @forelse($tenant->leases as $lease)
                            <tr>
                                <td><a href="{{ route('realestate.leases.show', $lease) }}">{{ $lease->code }}</a></td>
                                <td>{{ $lease->unit?->name }} <span class="text-muted small">{{ $lease->unit?->property?->name }}</span></td>
                                <td>{{ $lease->start_date?->format('d/m/Y') }} → {{ $lease->end_date?->format('d/m/Y') }}</td>
                                <td class="text-end">{{ number_format((float) $lease->rent_amount, 0, ',', ' ') }}</td>
                                <td><span class="badge bg-{{ $lease->statusEnum()->color() }}">{{ $lease->statusLabel() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center">{{ __('Aucun bail.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><strong>{{ __('Dernières factures de loyer') }}</strong></div>
        <div class="card-body">
            <table class="table table-sm align-middle">
                <thead><tr><th>{{ __('Facture') }}</th><th>{{ __('Période') }}</th><th class="text-end">{{ __('Total') }}</th><th class="text-end">{{ __('Payé') }}</th><th>{{ __('Statut') }}</th><th>{{ __('Quittance') }}</th></tr></thead>
                <tbody>
                @forelse($tenant->leases->flatMap->invoices->sortByDesc('id')->take(15) as $invoice)
                    <tr>
                        <td><a href="{{ route('realestate.rents.show', $invoice) }}">{{ $invoice->code }}</a></td>
                        <td>{{ $invoice->period_start?->format('d/m/Y') }} → {{ $invoice->period_end?->format('d/m/Y') }}</td>
                        <td class="text-end">{{ number_format((float) $invoice->total_amount, 0, ',', ' ') }}</td>
                        <td class="text-end">{{ number_format((float) $invoice->paid_amount, 0, ',', ' ') }}</td>
                        <td><span class="badge bg-{{ $invoice->statusEnum()->color() }}">{{ $invoice->statusLabel() }}</span></td>
                        <td>{{ $invoice->quittance_no ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center">{{ __('Aucune facture.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection

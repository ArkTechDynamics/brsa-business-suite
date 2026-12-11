@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    @include('portal::portal.partials.nav')
    @include('portal::portal.partials.flash')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-0"><i class="ti ti-user-circle"></i> {{ __('Bonjour :name', ['name' => $customer->company_name ?: $customer->name]) }}</h4>
            <small class="text-muted">{{ __('Espace client BRSA Business Suite') }}</small>
        </div>
        <a href="{{ route('portal.invoices.index') }}" class="btn btn-info btn-sm">
            <i class="ti ti-file-invoice"></i> {{ __('Mes factures') }}
        </a>
    </div>

    <div class="row">
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase">{{ __('Solde dû') }}</div>
                    <div class="h4 mt-2 mb-1">@include('portal::portal.partials.money', ['amount' => $summary['payable']])</div>
                    <div class="small text-muted">{{ __('Facturé :') }} @include('portal::portal.partials.money', ['amount' => $summary['invoiced']])</div>
                    <div class="small text-muted">{{ __('Payé :') }} @include('portal::portal.partials.money', ['amount' => $summary['paid']])</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase">{{ __('Dossiers en cours') }}</div>
                    <div class="h2 mt-2 mb-0">{{ $summary['open_dossiers'] }}</div>
                    <a class="small" href="{{ route('portal.transit.index') }}">{{ __('Suivre mes dossiers') }} →</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase">{{ __('Tickets ouverts') }}</div>
                    <div class="h2 mt-2 mb-0">{{ $summary['open_tickets'] }}</div>
                    <a class="small" href="{{ route('portal.tickets.index') }}">{{ __('Contacter le support') }} →</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase">{{ __('Prochaine échéance') }}</div>
                    @if ($summary['next_due'])
                        <div class="h5 mt-2 mb-1">{{ $summary['next_due']->reference_no }}</div>
                        <div class="small text-muted mb-1">
                            {{ $summary['next_due']->due_date ? \Illuminate\Support\Carbon::parse($summary['next_due']->due_date)->format('d/m/Y') : '—' }}
                        </div>
                        <div class="fw-semibold">@include('portal::portal.partials.money', ['amount' => $summary['next_due_amount']])</div>
                    @else
                        <div class="h6 mt-3 text-muted">{{ __('Aucune échéance à venir.') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-7 mb-3">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="ti ti-clock-dollar"></i> {{ __('Échéances à venir') }}</h5>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('portal.invoices.index') }}">{{ __('Tout voir') }}</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Facture') }}</th>
                                    <th>{{ __('Échéance') }}</th>
                                    <th class="text-right">{{ __('Solde') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($upcomingSales as $sale)
                                    @php($due = max(0, (float) $sale->grand_total - (float) ($sale->paid_amount ?? 0)))
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $sale->reference_no }}</div>
                                            <div class="small text-muted">{{ $sale->created_at?->format('d/m/Y') }}</div>
                                        </td>
                                        <td>
                                            @if ($sale->due_date)
                                                @php($dueDate = \Illuminate\Support\Carbon::parse($sale->due_date))
                                                <span class="badge badge-{{ $dueDate->isPast() ? 'danger' : 'light text-dark' }}">
                                                    {{ $dueDate->format('d/m/Y') }}
                                                </span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-right fw-semibold">@include('portal::portal.partials.money', ['amount' => $due])</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-4">{{ __('Aucune facture en attente.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="ti ti-ship"></i> {{ __('Dossiers en cours') }}</h5>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('portal.transit.index') }}">{{ __('Tout voir') }}</a>
                </div>
                <div class="card-body">
                    @forelse ($openDossiers as $dossier)
                        @php($badge = \Modules\Portal\Support\PortalLabels::transit((string) $dossier->status))
                        <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
                            <div>
                                <a href="{{ route('portal.transit.show', $dossier->id) }}" class="fw-semibold">{{ $dossier->reference_no }}</a>
                                <div class="small text-muted">{{ $dossier->bl_number ?: $dossier->port_destination ?: '—' }}</div>
                            </div>
                            <span class="badge badge-{{ $badge['color'] }}">{{ $badge['label'] }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">{{ __('Aucun dossier en cours.') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="ti ti-headset"></i> {{ __('Mes tickets ouverts') }}</h5>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('portal.tickets.index') }}">{{ __('Tout voir') }}</a>
                </div>
                <div class="card-body">
                    @forelse ($openTickets as $ticket)
                        @php($badge = \Modules\Portal\Support\PortalLabels::ticket((string) $ticket->status))
                        <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
                            <div>
                                <a href="{{ route('portal.tickets.show', $ticket->id) }}" class="fw-semibold">{{ $ticket->code }}</a>
                                <div class="small text-muted text-truncate" style="max-width: 220px">{{ $ticket->subject }}</div>
                            </div>
                            <span class="badge badge-{{ $badge['color'] }}">{{ $badge['label'] }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">{{ __('Aucun ticket ouvert.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    @include('portal::portal.partials.nav')
    @include('portal::portal.partials.flash')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-0"><i class="ti ti-ship"></i> {{ __('Mes dossiers de transit') }}</h4>
            <small class="text-muted">{{ __('Suivi de vos opérations douanières et logistiques') }}</small>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-5 mb-2">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                           placeholder="{{ __('Référence, BL, booking…') }}">
                </div>
                <div class="col-md-4 mb-2">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <button class="btn btn-secondary w-100" type="submit"><i class="ti ti-search"></i> {{ __('Rechercher') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Référence') }}</th>
                            <th>{{ __('Type / régime') }}</th>
                            <th>{{ __('BL') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Avancement') }}</th>
                            <th>{{ __('Frais estimés') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dossiers as $dossier)
                            @php($badge = \Modules\Portal\Support\PortalLabels::transit((string) $dossier->status))
                            <tr>
                                <td>
                                    <a class="fw-semibold" href="{{ route('portal.transit.show', $dossier->id) }}">{{ $dossier->reference_no }}</a>
                                    <div class="small text-muted">{{ $dossier->arrival_date?->format('d/m/Y') ?: '—' }}</div>
                                </td>
                                <td>
                                    <div>{{ config('transit.dossier_types.' . $dossier->type, $dossier->type) }}</div>
                                    <div class="small text-muted">{{ $dossier->regime ?: '—' }}</div>
                                </td>
                                <td>{{ $dossier->bl_number ?: '—' }}</td>
                                <td><span class="badge badge-{{ $badge['color'] }}">{{ $badge['label'] }}</span></td>
                                <td style="min-width: 120px">
                                    <div class="progress" style="height: 8px">
                                        <div class="progress-bar" style="width: {{ (int) $dossier->progress }}%"></div>
                                    </div>
                                    <small class="text-muted">{{ (int) $dossier->progress }} %</small>
                                </td>
                                <td>@include('portal::portal.partials.money', ['amount' => $dossier->estimated_charges_amount])</td>
                                <td class="text-right">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('portal.transit.show', $dossier->id) }}">
                                        <i class="ti ti-eye"></i> {{ __('Voir') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">{{ __('Aucun dossier de transit pour le moment.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $dossiers->links() }}
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-file-delta"></i> {{ __('Avenants') }}</h4>
            <small class="text-muted">{{ __('Avenants de tous les chantiers') }}</small>
        </div>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-5">
                    <select name="site_id" class="form-control">
                        <option value="">{{ __('Tous les chantiers') }}</option>
                        @foreach($sites as $site)
                            <option value="{{ $site->id }}" @selected((string) request('site_id') === (string) $site->id)>{{ $site->code }} · {{ $site->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-control">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-secondary w-100" type="submit"><i class="ti ti-search"></i> {{ __('Filtrer') }}</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr>
                        <th>{{ __('Code') }}</th><th>{{ __('Chantier') }}</th><th>{{ __('Objet') }}</th>
                        <th class="text-end">{{ __('Écart montant') }}</th><th class="text-end">{{ __('Délai') }}</th>
                        <th>{{ __('Statut') }}</th><th>{{ __('Approuvé le') }}</th><th class="text-end">{{ __('Action') }}</th>
                    </tr></thead>
                    <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td class="fw-semibold">{{ $order->code }}</td>
                            <td><a href="{{ route('construction.sites.show', ['site' => $order->site_id, 'tab' => 'variations']) }}">{{ $order->site?->code }}</a></td>
                            <td>{{ $order->title }}</td>
                            <td class="text-end {{ (float) $order->amount_delta < 0 ? 'text-danger' : 'text-success' }}">{{ number_format((float) $order->amount_delta, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ (int) $order->time_extension_days }} j</td>
                            <td><span class="badge bg-{{ $order->status?->color() ?? 'secondary' }}">{{ $order->statusLabel() }}</span></td>
                            <td class="small">{{ $order->approved_at?->format('d/m/Y H:i') ?: '—' }}</td>
                            <td class="text-end">
                                @can('construction-variation-order-manage')
                                @if($order->getRawOriginal('status') === 'submitted')
                                <form action="{{ route('construction.variation-orders.approve', $order) }}" method="POST">@csrf
                                    <button class="btn btn-sm btn-outline-success">{{ __('Approuver') }}</button>
                                </form>
                                @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucun avenant.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            {{ $orders->links() }}
        </div>
    </div>
</section>
@endsection

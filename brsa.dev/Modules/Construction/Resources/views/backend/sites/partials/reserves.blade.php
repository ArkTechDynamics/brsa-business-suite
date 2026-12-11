<h6 class="text-muted">{{ __('Réserves / malfaçons') }}</h6>
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('Date') }}</th><th>{{ __('Description') }}</th><th>{{ __('Gravité') }}</th>
            <th>{{ __('Statut') }}</th><th>{{ __('Situation') }}</th><th>{{ __('Levée') }}</th><th class="text-end">{{ __('Action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($site->reserves as $reserve)
            <tr>
                <td>{{ $reserve->raised_at?->format('d/m/Y') ?: $reserve->created_at?->format('d/m/Y') }}</td>
                <td>{{ \Illuminate\Support\Str::limit($reserve->description, 100) }}</td>
                <td><span class="badge bg-{{ $reserve->severity?->color() ?? 'secondary' }}">{{ $reserve->severityLabel() }}</span></td>
                <td><span class="badge bg-{{ $reserve->status?->color() ?? 'secondary' }}">{{ $reserve->statusLabel() }}</span></td>
                <td class="small">{{ $reserve->statement?->code ?: '—' }}</td>
                <td class="small">{{ $reserve->lifted_at?->format('d/m/Y') ?: '—' }}</td>
                <td class="text-end">
                    @can('construction-reserve-manage')
                    @if($reserve->status?->isOpen())
                    <form action="{{ route('construction.reserves.lift', $reserve) }}" method="POST" onsubmit="return confirm('{{ __('Marquer cette réserve comme levée ?') }}')">
                        @csrf
                        <button class="btn btn-sm btn-outline-success"><i class="ti ti-check"></i> {{ __('Lever') }}</button>
                    </form>
                    @endif
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted text-center">{{ __('Aucune réserve.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@can('construction-reserve-manage')
<form method="POST" action="{{ route('construction.reserves.store', $site) }}" class="row g-2 border-top pt-3 mb-4">
    @csrf
    <div class="col-12"><strong class="small">{{ __('Signaler une réserve') }}</strong></div>
    <div class="col-md-4"><input type="text" name="description" required class="form-control form-control-sm" placeholder="{{ __('Description de la réserve') }} *" value="{{ old('description') }}"></div>
    <div class="col-md-2">
        <select name="severity" class="form-control form-control-sm">
            @foreach($reserveSeverities as $key => $label)<option value="{{ $key }}" @selected(old('severity') === $key)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="status" class="form-control form-control-sm">
            @foreach($reserveStatuses as $key => $label)<option value="{{ $key }}" @selected(old('status', 'open') === $key)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="statement_id" class="form-control form-control-sm">
            <option value="">{{ __('Situation liée') }}</option>
            @foreach($site->statements as $statement)
                <option value="{{ $statement->id }}" @selected((int) old('statement_id') === (int) $statement->id)>{{ $statement->code }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><button class="btn btn-sm btn-info w-100"><i class="ti ti-plus"></i> {{ __('Ajouter') }}</button></div>
</form>
@endcan

<h6 class="text-muted">{{ __('Réceptions') }}</h6>
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('Type') }}</th><th>{{ __('Date') }}</th><th>{{ __('Statut') }}</th>
            <th class="text-end">{{ __('Retenue libérée') }}</th><th>{{ __('Signée client') }}</th><th>{{ __('Notes') }}</th>
        </tr></thead>
        <tbody>
        @forelse($site->acceptances as $acceptance)
            <tr>
                <td>{{ $acceptance->typeLabel() }}</td>
                <td>{{ $acceptance->acceptance_date?->format('d/m/Y') }}</td>
                <td><span class="badge bg-{{ $acceptance->status?->color() ?? 'secondary' }}">{{ $acceptance->statusLabel() }}</span></td>
                <td class="text-end">{{ number_format((float) $acceptance->retention_release_amount, 0, ',', ' ') }}</td>
                <td>{{ $acceptance->signed_by_client_at?->format('d/m/Y') ?: '—' }}</td>
                <td class="small">{{ \Illuminate\Support\Str::limit((string) $acceptance->notes, 80) }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-muted text-center">{{ __('Aucune réception enregistrée.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@can('construction-acceptance-manage')
<form method="POST" action="{{ route('construction.acceptances.store', $site) }}" class="row g-2 border-top pt-3">
    @csrf
    <div class="col-12"><strong class="small">{{ __('Enregistrer une réception') }}</strong></div>
    <div class="col-md-2">
        <select name="acceptance_type" class="form-control form-control-sm">
            @foreach($acceptanceTypes as $key => $label)<option value="{{ $key }}" @selected(old('acceptance_type') === $key)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="acceptance_date" required class="form-control form-control-sm" value="{{ old('acceptance_date', now()->toDateString()) }}"></div>
    <div class="col-md-2">
        <select name="status" class="form-control form-control-sm">
            @foreach($acceptanceStatuses as $key => $label)<option value="{{ $key }}" @selected(old('status', 'draft') === $key)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="number" step="0.01" min="0" name="retention_release_amount" class="form-control form-control-sm" placeholder="{{ __('Retenue libérée') }}" value="{{ old('retention_release_amount', 0) }}"></div>
    <div class="col-md-2"><input type="date" name="signed_by_client_at" class="form-control form-control-sm" value="{{ old('signed_by_client_at') }}"></div>
    <div class="col-md-1"><button class="btn btn-sm btn-info w-100"><i class="ti ti-plus"></i></button></div>
    <div class="col-md-6"><input type="text" name="notes" class="form-control form-control-sm" placeholder="{{ __('Notes') }}" value="{{ old('notes') }}"></div>
</form>
@endcan

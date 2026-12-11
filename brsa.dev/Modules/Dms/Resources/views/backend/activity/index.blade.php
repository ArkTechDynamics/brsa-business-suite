@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-history"></i> {{ __('Journal d\'activité GED') }}</h4>
            <small class="text-muted">{{ __('Consultations, téléchargements, partages et modifications') }}</small>
        </div>
        <a href="{{ route('dms.documents.index') }}" class="btn btn-light">{{ __('Explorateur') }}</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('dms.activity.index') }}" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Titre ou nom de fichier…') }}">
                </div>
                <div class="col-md-3">
                    <select name="action" class="form-select form-select-sm">
                        <option value="">{{ __('Toutes les actions') }}</option>
                        @foreach($actions as $action)
                            <option value="{{ $action->value }}" @selected(request('action') === $action->value)>{{ $action->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm" title="{{ __('Du') }}">
                </div>
                <div class="col-md-2">
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm" title="{{ __('Au') }}">
                </div>
                <div class="col-md-1">
                    <button class="btn btn-sm btn-secondary w-100"><i class="ti ti-search"></i></button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Document') }}</th>
                            <th>{{ __('Action') }}</th>
                            <th>{{ __('Acteur') }}</th>
                            <th>{{ __('IP') }}</th>
                            <th>{{ __('Détails') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($activities as $activity)
                            <tr>
                                <td class="text-nowrap">{{ $activity->created_at?->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($activity->document && ! $activity->document->trashed())
                                        <a href="{{ route('dms.documents.show', $activity->document) }}">{{ $activity->document->title }}</a>
                                    @else
                                        {{ $activity->document?->title ?: '#' . $activity->document_id }}
                                        <span class="badge bg-secondary">{{ __('supprimé') }}</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-{{ $activity->actionColor() }}">{{ $activity->actionLabel() }}</span></td>
                                <td>{{ $activity->actor?->name ?: __('Système') }}</td>
                                <td class="text-muted small">{{ $activity->ip_address ?: '—' }}</td>
                                <td class="text-muted small text-truncate" style="max-width: 260px">
                                    @if(!empty($activity->metadata))
                                        {{ collect($activity->metadata)->map(fn ($value, $key) => $key . '=' . (is_scalar($value) ? $value : json_encode($value)))->implode(' · ') }}
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">{{ __('Aucune activité enregistrée.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $activities->links() }}
        </div>
    </div>
</section>
@endsection

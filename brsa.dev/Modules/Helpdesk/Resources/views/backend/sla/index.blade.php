@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-alarm"></i> {{ __('Politiques SLA') }}</h4>
            <small class="text-muted">{{ __('Délais de première réponse et de résolution, horaires ouvrés') }}</small>
        </div>
        <a href="{{ route('helpdesk.tickets.index') }}" class="btn btn-light">{{ __('Retour aux tickets') }}</a>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><strong>{{ $editing ? __('Modifier la politique') : __('Nouvelle politique SLA') }}</strong></div>
                <div class="card-body">
                    @php
                        $hours = $editing?->business_hours ?? [];
                        $selectedDays = old('business_hours_days', $hours['days'] ?? []);
                        $hoursEnabled = (bool) old('business_hours_enabled', !empty($hours['days']));
                    @endphp
                    <form method="POST" action="{{ $editing ? route('helpdesk.sla.update', $editing) : route('helpdesk.sla.store') }}">
                        @csrf
                        @if($editing) @method('PUT') @endif
                        <div class="mb-2">
                            <label class="form-label">{{ __('Nom') }} *</label>
                            <input type="text" name="name" class="form-control" required maxlength="120" value="{{ old('name', $editing?->name) }}">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('Description') }}</label>
                            <textarea name="description" rows="2" class="form-control">{{ old('description', $editing?->description) }}</textarea>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label">{{ __('1re réponse (min)') }} *</label>
                                <input type="number" min="1" name="first_response_minutes" class="form-control" required
                                       value="{{ old('first_response_minutes', $editing?->first_response_minutes ?? 240) }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label">{{ __('Résolution (min)') }} *</label>
                                <input type="number" min="1" name="resolution_minutes" class="form-control" required
                                       value="{{ old('resolution_minutes', $editing?->resolution_minutes ?? 2880) }}">
                            </div>
                        </div>
                        <div class="form-check mb-1">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" id="sla-active" class="form-check-input"
                                   @checked((bool) old('is_active', $editing?->is_active ?? true))>
                            <label class="form-check-label" for="sla-active">{{ __('Active') }}</label>
                        </div>
                        <div class="form-check mb-2">
                            <input type="hidden" name="is_default" value="0">
                            <input type="checkbox" name="is_default" value="1" id="sla-default" class="form-check-input"
                                   @checked((bool) old('is_default', $editing?->is_default ?? false))>
                            <label class="form-check-label" for="sla-default">{{ __('Politique par défaut') }}</label>
                        </div>

                        <hr>
                        <div class="form-check mb-2">
                            <input type="hidden" name="business_hours_enabled" value="0">
                            <input type="checkbox" name="business_hours_enabled" value="1" id="sla-hours" class="form-check-input"
                                   @checked($hoursEnabled)>
                            <label class="form-check-label" for="sla-hours">{{ __('Limiter aux horaires ouvrés') }}</label>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('Jours ouvrés') }}</label>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach([1 => __('Lun'), 2 => __('Mar'), 3 => __('Mer'), 4 => __('Jeu'), 5 => __('Ven'), 6 => __('Sam'), 7 => __('Dim')] as $day => $label)
                                    <label class="border rounded px-2 py-1 mb-0 small">
                                        <input type="checkbox" name="business_hours_days[]" value="{{ $day }}"
                                               @checked(in_array($day, array_map('intval', (array) $selectedDays), true))>
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">{{ __('Ouverture') }}</label>
                                <input type="time" name="business_hours_start" class="form-control" value="{{ old('business_hours_start', $hours['start'] ?? '08:00') }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label">{{ __('Fermeture') }}</label>
                                <input type="time" name="business_hours_end" class="form-control" value="{{ old('business_hours_end', $hours['end'] ?? '18:00') }}">
                            </div>
                        </div>

                        <button class="btn btn-info w-100"><i class="ti ti-device-floppy"></i> {{ $editing ? __('Mettre à jour') : __('Créer') }}</button>
                        @if($editing)
                            <a href="{{ route('helpdesk.sla.index') }}" class="btn btn-light w-100 mt-2">{{ __('Annuler') }}</a>
                        @endif
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><strong>{{ __('Politiques configurées') }}</strong></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Nom') }}</th>
                                    <th>{{ __('1re réponse') }}</th>
                                    <th>{{ __('Résolution') }}</th>
                                    <th>{{ __('Horaires') }}</th>
                                    <th>{{ __('Usage') }}</th>
                                    <th>{{ __('État') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($policies as $policy)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $policy->name }}</div>
                                        @if($policy->is_default)
                                            <span class="badge bg-info">{{ __('Par défaut') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ \Modules\Helpdesk\Support\Duration::human($policy->first_response_minutes) }}</td>
                                    <td>{{ \Modules\Helpdesk\Support\Duration::human($policy->resolution_minutes) }}</td>
                                    <td class="small">{{ $sla->businessHoursSummary($policy->business_hours) }}</td>
                                    <td class="small">
                                        {{ __(':categories catégorie(s)', ['categories' => (int) $policy->categories_count]) }}<br>
                                        {{ __(':tickets ticket(s)', ['tickets' => (int) $policy->tickets_count]) }}
                                    </td>
                                    <td>
                                        @if($policy->is_active)
                                            <span class="badge bg-success">{{ __('Active') }}</span>
                                        @else
                                            <span class="badge bg-secondary">{{ __('Inactive') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('helpdesk.sla.index', ['edit' => $policy->id]) }}" class="btn btn-sm btn-outline-secondary">
                                            <i class="ti ti-edit"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Aucune politique SLA : les délais par défaut du module s’appliquent.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

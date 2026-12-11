@php $editing = $site->dailyReports->firstWhere('id', (int) request('edit')); @endphp
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('Date') }}</th><th>{{ __('Météo') }}</th><th class="text-end">{{ __('Effectif') }}</th>
            <th>{{ __('Travaux réalisés') }}</th><th>{{ __('Statut') }}</th><th>{{ __('Saisi par') }}</th><th class="text-end">{{ __('Action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($site->dailyReports as $report)
            <tr>
                <td class="fw-semibold">{{ $report->report_date?->format('d/m/Y') }}</td>
                <td>{{ $report->weatherLabel() }}</td>
                <td class="text-end">{{ (int) $report->workforce_count }}</td>
                <td>{{ \Illuminate\Support\Str::limit($report->work_done, 90) }}</td>
                <td><span class="badge bg-{{ $report->status?->color() ?? 'secondary' }}">{{ $report->statusLabel() }}</span></td>
                <td class="small">{{ $report->submitter?->name ?: '—' }}</td>
                <td class="text-end">
                    @can('construction-daily-report-manage')
                    <a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'daily', 'edit' => $report->id]) }}#daily" class="btn btn-sm btn-outline-secondary"><i class="ti ti-edit"></i></a>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted text-center">{{ __('Aucun rapport journalier.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@can('construction-daily-report-manage')
<form method="POST" action="{{ $editing ? route('construction.daily-reports.update', $editing) : route('construction.daily-reports.store', $site) }}" class="row g-2 border-top pt-3">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="col-12"><strong class="small">{{ $editing ? __('Modifier le rapport du') . ' ' . $editing->report_date?->format('d/m/Y') : __('Nouveau rapport journalier') }}</strong></div>
    <div class="col-md-2"><input type="date" name="report_date" required class="form-control form-control-sm" value="{{ old('report_date', $editing?->report_date?->format('Y-m-d') ?? now()->toDateString()) }}"></div>
    <div class="col-md-2">
        <select name="weather" class="form-control form-control-sm">
            <option value="">{{ __('Météo') }}</option>
            @foreach($weatherConditions as $key => $label)
                <option value="{{ $key }}" @selected(old('weather', $editing?->weather) === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-1"><input type="number" min="0" name="workforce_count" class="form-control form-control-sm" placeholder="{{ __('Effectif') }}" value="{{ old('workforce_count', $editing?->workforce_count ?? 0) }}"></div>
    <div class="col-md-2">
        <select name="status" class="form-control form-control-sm">
            @foreach($dailyStatuses as $key => $label)
                <option value="{{ $key }}" @selected(old('status', $editing?->status?->value ?? 'draft') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3"><input type="text" name="work_done" required class="form-control form-control-sm" placeholder="{{ __('Travaux réalisés') }} *" value="{{ old('work_done', $editing?->work_done) }}"></div>
    <div class="col-md-1"><button class="btn btn-sm btn-info w-100"><i class="ti {{ $editing ? 'ti-device-floppy' : 'ti-plus' }}"></i></button></div>
    <div class="col-md-4"><input type="text" name="incidents" class="form-control form-control-sm" placeholder="{{ __('Incidents') }}" value="{{ old('incidents', $editing?->incidents) }}"></div>
    <div class="col-md-4"><input type="text" name="equipment_notes" class="form-control form-control-sm" placeholder="{{ __('Notes matériel') }}" value="{{ old('equipment_notes', $editing?->equipment_notes) }}"></div>
    @if($editing)
    <div class="col-md-2"><a href="{{ route('construction.sites.show', ['site' => $site, 'tab' => 'daily']) }}#daily" class="btn btn-sm btn-light w-100">{{ __('Annuler') }}</a></div>
    @endif
</form>
@endcan

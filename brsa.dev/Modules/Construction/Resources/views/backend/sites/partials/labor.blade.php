@php $logs = $site->laborLogs; @endphp
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle">
        <thead><tr>
            <th>{{ __('Date') }}</th><th>{{ __('Ouvrier') }}</th><th>{{ __('Tâche') }}</th>
            <th class="text-end">{{ __('Heures') }}</th><th class="text-end">{{ __('Taux horaire') }}</th><th class="text-end">{{ __('Coût') }}</th>
        </tr></thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td>{{ $log->log_date?->format('d/m/Y') }}</td>
                <td>{{ $log->workerLabel() }}</td>
                <td class="small">{{ \Illuminate\Support\Str::limit((string) $log->task_description, 80) ?: '—' }}</td>
                <td class="text-end">{{ number_format((float) $log->hours, 2, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $log->hourly_rate, 0, ',', ' ') }}</td>
                <td class="text-end">{{ number_format((float) $log->total_cost, 0, ',', ' ') }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-muted text-center">{{ __('Aucune main-d\'œuvre enregistrée.') }}</td></tr>
        @endforelse
        </tbody>
        <tfoot>
            <tr class="fw-semibold">
                <td colspan="5">{{ __('Total') }}</td>
                <td class="text-end">{{ number_format((float) $logs->sum('total_cost'), 0, ',', ' ') }}</td>
            </tr>
        </tfoot>
    </table>
</div>

@can('construction-labor-manage')
<form method="POST" action="{{ route('construction.labor.store', $site) }}" class="row g-2 border-top pt-3">
    @csrf
    <div class="col-12"><strong class="small">{{ __('Enregistrer la main-d\'œuvre') }}</strong></div>
    <div class="col-md-2"><input type="date" name="log_date" required class="form-control form-control-sm" value="{{ old('log_date', now()->toDateString()) }}"></div>
    <div class="col-md-2">
        <select name="employee_id" class="form-control form-control-sm">
            <option value="">{{ __('Employé') }}</option>
            @foreach($employees as $employee)
                <option value="{{ $employee->id }}" @selected((int) old('employee_id') === (int) $employee->id)>{{ $employee->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="text" name="worker_name" class="form-control form-control-sm" placeholder="{{ __('Ou nom ouvrier') }}" value="{{ old('worker_name') }}"></div>
    <div class="col-md-1"><input type="number" step="0.01" min="0" name="hours" required class="form-control form-control-sm" placeholder="{{ __('Heures') }}" value="{{ old('hours', 0) }}"></div>
    <div class="col-md-1"><input type="number" step="0.01" min="0" name="hourly_rate" required class="form-control form-control-sm" placeholder="{{ __('Taux/h') }}" value="{{ old('hourly_rate', 0) }}"></div>
    <div class="col-md-3"><input type="text" name="task_description" class="form-control form-control-sm" placeholder="{{ __('Tâche réalisée') }}" value="{{ old('task_description') }}"></div>
    <div class="col-md-1"><button class="btn btn-sm btn-info w-100"><i class="ti ti-plus"></i></button></div>
</form>
@endcan

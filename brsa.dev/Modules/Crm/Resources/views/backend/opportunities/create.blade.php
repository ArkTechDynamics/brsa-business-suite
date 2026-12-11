@extends('backend.layout.main')

@section('content')
@php($o = $opportunity ?? null)
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-target"></i> {{ $o ? __('Modifier l\'opportunité') : __('Nouvelle opportunité') }}</h4>
        <a href="{{ $o ? route('crm.opportunities.show', $o) : route('crm.opportunities.index') }}" class="btn btn-light">{{ __('Retour') }}</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $o ? route('crm.opportunities.update', $o) : route('crm.opportunities.store') }}">
        @csrf
        @if($o) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Informations principales') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('Nom de l\'opportunité') }} *</label>
                    <input type="text" name="name" class="form-control" required value="{{ old('name', $o?->name) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Pipeline') }} *</label>
                    <select name="pipeline_id" id="pipeline-select" class="form-control" required>
                        @foreach($pipelines as $pipeline)
                            <option value="{{ $pipeline->id }}" @selected((int) old('pipeline_id', $o?->pipeline_id ?? $pipelines->first()?->id) === (int) $pipeline->id)>{{ $pipeline->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Étape') }} *</label>
                    <select name="stage_id" id="stage-select" class="form-control" required>
                        @foreach($pipelines as $pipeline)
                            @foreach($pipeline->stages as $stage)
                                <option value="{{ $stage->id }}"
                                        data-pipeline="{{ $pipeline->id }}"
                                        data-probability="{{ $stage->probability }}"
                                        data-type="{{ $stage->type }}"
                                        @selected((int) old('stage_id', $o?->stage_id) === (int) $stage->id)>
                                    {{ $stage->name }} ({{ $stage->probability }} %)
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Prospect lié') }}</label>
                    <select name="lead_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($leads as $lead)
                            <option value="{{ $lead->id }}" @selected((int) old('lead_id', $o?->lead_id) === (int) $lead->id)>{{ $lead->code }} · {{ $lead->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Client') }}</label>
                    <select name="customer_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((int) old('customer_id', $o?->customer_id) === (int) $customer->id)>{{ $customer->company_name ?: $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Responsable') }}</label>
                    <select name="owner_id" class="form-control">
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" @selected((int) old('owner_id', $o?->owner_id ?? auth()->id()) === (int) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Source') }}</label>
                    <select name="source_id" class="form-control">
                        <option value="">{{ __('— Aucune —') }}</option>
                        @foreach($sources as $source)
                            <option value="{{ $source->id }}" @selected((int) old('source_id', $o?->source_id) === (int) $source->id)>{{ $source->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Date de clôture prévue') }}</label>
                    <input type="date" name="expected_close_date" class="form-control" value="{{ old('expected_close_date', $o?->expected_close_date?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Motif de perte') }}</label>
                    <select name="lost_reason_id" class="form-control">
                        <option value="">{{ __('— Aucun —') }}</option>
                        @foreach($lostReasons as $reason)
                            <option value="{{ $reason->id }}" @selected((int) old('lost_reason_id', $o?->lost_reason_id) === (int) $reason->id)>{{ $reason->name }}</option>
                        @endforeach
                    </select>
                    <small class="text-muted">{{ __('Obligatoire si l\'étape choisie est de type « perdue ».') }}</small>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><strong>{{ __('Montant et probabilité') }}</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Montant') }}</label>
                    <input type="number" step="0.0001" min="0" name="amount" class="form-control" value="{{ old('amount', $o?->amount ?? 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Devise') }}</label>
                    <select name="currency_id" class="form-control">
                        <option value="">{{ __('— Aucune —') }}</option>
                        @foreach($currencies as $currency)
                            <option value="{{ $currency->id }}" @selected((int) old('currency_id', $o?->currency_id) === (int) $currency->id)>{{ $currency->name }} ({{ $currency->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Taux de change') }}</label>
                    <input type="number" step="0.00000001" min="0" name="exchange_rate" class="form-control" value="{{ old('exchange_rate', $o?->exchange_rate ?? 1) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Probabilité (%)') }}</label>
                    <input type="number" min="0" max="100" name="probability" id="probability-input" class="form-control" value="{{ old('probability', $o?->probability) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">{{ __('Description') }}</label>
                    <textarea name="description" rows="3" class="form-control">{{ old('description', $o?->description) }}</textarea>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ $o ? __('Mettre à jour') : __('Créer l\'opportunité') }}</button>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script>
(function () {
    const pipeline = document.getElementById('pipeline-select');
    const stage = document.getElementById('stage-select');
    const probability = document.getElementById('probability-input');

    function syncProbability() {
        const option = stage.selectedOptions[0];
        if (option && probability) {
            probability.value = option.dataset.probability;
        }
    }

    function filterStages() {
        const pipelineId = pipeline.value;
        let firstVisible = null;

        Array.from(stage.options).forEach(option => {
            const visible = option.dataset.pipeline === pipelineId;
            option.hidden = !visible;
            option.disabled = !visible;
            if (visible && !firstVisible) {
                firstVisible = option;
            }
        });

        if (!stage.selectedOptions.length || stage.selectedOptions[0].disabled) {
            if (firstVisible) {
                stage.value = firstVisible.value;
            }
        }
        syncProbability();
    }

    pipeline.addEventListener('change', filterStages);
    stage.addEventListener('change', syncProbability);
    filterStages();
})();
</script>
@endpush

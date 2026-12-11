@php $s = $site ?? null; @endphp

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="card mb-3">
    <div class="card-header"><strong>{{ __('Informations générales') }}</strong></div>
    <div class="card-body row g-3">
        <div class="col-md-6">
            <label class="form-label">{{ __('Nom du chantier') }} *</label>
            <input type="text" name="name" required class="form-control" value="{{ old('name', $s?->name) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">{{ __('Type de chantier') }} *</label>
            <select name="site_type" class="form-control" required>
                @foreach($siteTypes as $key => $label)
                    <option value="{{ $key }}" @selected(old('site_type', $s?->site_type ?? 'building') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">{{ __('Statut') }}</label>
            @if($s)
                <div class="form-control-plaintext"><span class="badge bg-{{ $s->status?->color() ?? 'secondary' }}">{{ $s->statusLabel() }}</span></div>
                <small class="text-muted">{{ __('Le statut se change depuis la fiche chantier (workflow).') }}</small>
            @else
                <div class="form-control-plaintext"><span class="badge bg-secondary">{{ __('Brouillon') }}</span></div>
                <small class="text-muted">{{ __('Le chantier démarre en brouillon.') }}</small>
            @endif
        </div>

        <div class="col-md-6">
            <label class="form-label">{{ __('Projet SalePro associé') }}</label>
            <select name="project_id" class="form-control">
                <option value="">{{ $s ? __('— Conserver le projet actuel —') : __('— Créer automatiquement un projet BTP —') }}</option>
                @foreach($projects as $project)
                    <option value="{{ $project->id }}" @selected((int) old('project_id', $s?->project_id) === (int) $project->id)>{{ $project->title }}</option>
                @endforeach
            </select>
            <small class="text-muted">{{ __('Un projet est créé automatiquement si aucun projet n\'est sélectionné.') }}</small>
        </div>
        <div class="col-md-3">
            <label class="form-label">{{ __('Client / maître d\'ouvrage') }}</label>
            <select name="customer_id" class="form-control">
                <option value="">{{ __('— Aucun —') }}</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" @selected((int) old('customer_id', $s?->customer_id) === (int) $customer->id)>{{ $customer->company_name ?: $customer->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">{{ __('Conducteur de travaux') }}</label>
            <select name="manager_id" class="form-control">
                <option value="">{{ __('— Aucun —') }}</option>
                @foreach($managers as $manager)
                    <option value="{{ $manager->id }}" @selected((int) old('manager_id', $s?->manager_id) === (int) $manager->id)>{{ $manager->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label">{{ __('Adresse') }}</label>
            <input type="text" name="address" class="form-control" value="{{ old('address', $s?->address) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">{{ __('Ville') }}</label>
            <input type="text" name="city" class="form-control" value="{{ old('city', $s?->city) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">{{ __('Pays') }}</label>
            <select name="country_id" class="form-control">
                <option value="">{{ __('— Aucun —') }}</option>
                @foreach($countries ?? [] as $country)
                    <option value="{{ $country->id }}" @selected((int) old('country_id', $s?->country_id) === (int) $country->id)>{{ $country->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">{{ __('Date de démarrage') }} *</label>
            <input type="date" name="start_date" required class="form-control" value="{{ old('start_date', $s?->start_date?->format('Y-m-d')) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">{{ __('Fin prévue') }} *</label>
            <input type="date" name="planned_end_date" required class="form-control" value="{{ old('planned_end_date', $s?->planned_end_date?->format('Y-m-d')) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">{{ __('Maître d\'œuvre') }}</label>
            <input type="text" name="engineer_name" class="form-control" value="{{ old('engineer_name', $s?->engineer_name) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">{{ __('Architecte') }}</label>
            <input type="text" name="architect_name" class="form-control" value="{{ old('architect_name', $s?->architect_name) }}">
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><strong>{{ __('Montants et paramètres financiers') }}</strong></div>
    <div class="card-body row g-3">
        <div class="col-md-3">
            <label class="form-label">{{ __('Montant du marché initial') }}</label>
            <input type="number" step="0.01" min="0" name="contract_amount" class="form-control" value="{{ old('contract_amount', $s?->contract_amount ?? 0) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">{{ __('Budget de référence') }}</label>
            <input type="number" step="0.01" min="0" name="budget_amount" class="form-control" value="{{ old('budget_amount', $s?->budget_amount ?? 0) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">{{ __('Retenue de garantie (%)') }}</label>
            <input type="number" step="0.01" min="0" max="100" name="retention_rate" class="form-control" value="{{ old('retention_rate', $s?->retention_rate ?? config('construction.retention_rate_default', 5)) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">{{ __('Avance de démarrage (%)') }}</label>
            <input type="number" step="0.01" min="0" max="100" name="advance_rate" class="form-control" value="{{ old('advance_rate', $s?->advance_rate ?? 0) }}">
        </div>
        <div class="col-12">
            <label class="form-label">{{ __('Notes') }}</label>
            <textarea name="notes" rows="3" class="form-control">{{ old('notes', $s?->notes) }}</textarea>
        </div>
    </div>
</div>

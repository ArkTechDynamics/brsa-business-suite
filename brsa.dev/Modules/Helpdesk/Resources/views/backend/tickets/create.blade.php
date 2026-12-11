@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="ti ti-ticket"></i> {{ __('Nouveau ticket support') }}</h4>
        <a href="{{ route('helpdesk.tickets.index') }}" class="btn btn-light">{{ __('Retour à la liste') }}</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('helpdesk.tickets.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-header"><strong>{{ __('Demande') }}</strong></div>
                    <div class="card-body row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('Sujet') }} *</label>
                            <input type="text" name="subject" class="form-control" required maxlength="191"
                                   value="{{ old('subject') }}" placeholder="{{ __('Ex. Facture non reçue pour la vente S-2026-000123') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Description détaillée') }} *</label>
                            <textarea name="description" rows="7" class="form-control" required
                                      placeholder="{{ __('Décrivez le problème, les étapes, les pièces concernées…') }}">{{ old('description') }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Pièces jointes') }}</label>
                            <input type="file" name="attachments[]" multiple class="form-control">
                            <small class="text-muted">{{ __('Formats acceptés : :formats (max :size Mo par fichier).', [
                                'formats' => implode(', ', (array) config('helpdesk.attachments.mimes', [])),
                                'size' => round((int) config('helpdesk.attachments.max_kb', 10240) / 1024, 1),
                            ]) }}</small>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><strong>{{ __('Demandeur') }}</strong></div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Client existant') }}</label>
                            <select name="customer_id" class="form-control">
                                <option value="">{{ __('— Aucun (ticket interne) —') }}</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}" @selected((int) old('customer_id') === (int) $customer->id)>
                                        {{ $customer->company_name ?: $customer->name }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">{{ __('Si renseigné, le client devient le demandeur du ticket.') }}</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Nom du contact') }}</label>
                            <input type="text" name="contact_name" class="form-control" maxlength="191" value="{{ old('contact_name') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Email du contact') }}</label>
                            <input type="email" name="contact_email" class="form-control" maxlength="120" value="{{ old('contact_email') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Téléphone du contact') }}</label>
                            <input type="text" name="contact_phone" class="form-control" maxlength="40" value="{{ old('contact_phone') }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header"><strong>{{ __('Qualification') }}</strong></div>
                    <div class="card-body row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('Catégorie') }}</label>
                            <select name="category_id" class="form-control">
                                <option value="">{{ __('— Non catégorisé —') }}</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((int) old('category_id') === (int) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">{{ __('La politique SLA de la catégorie est appliquée automatiquement.') }}</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Priorité') }} *</label>
                            <select name="priority" class="form-control" required>
                                @foreach($priorities as $key => $label)
                                    <option value="{{ $key }}" @selected(old('priority', 'medium') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Origine') }}</label>
                            <select name="source" class="form-control">
                                @foreach($sources as $key => $label)
                                    <option value="{{ $key }}" @selected(old('source', 'internal') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Agent assigné') }}</label>
                            <select name="assigned_to" class="form-control">
                                <option value="">{{ __('— Non assigné —') }}</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" @selected((int) old('assigned_to') === (int) $user->id)>{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Étiquettes') }}</label>
                            <input type="text" name="tags" class="form-control" maxlength="255"
                                   value="{{ old('tags') }}" placeholder="{{ __('facture, livraison, urgent…') }}">
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><strong>{{ __('Liens') }}</strong></div>
                    <div class="card-body row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('Projet') }}</label>
                            <select name="project_id" class="form-control">
                                <option value="">{{ __('— Aucun —') }}</option>
                                @foreach($projects as $project)
                                    <option value="{{ $project->id }}" @selected((int) old('project_id') === (int) $project->id)>{{ $project->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Vente / facture') }}</label>
                            <select name="sale_id" class="form-control">
                                <option value="">{{ __('— Aucune —') }}</option>
                                @foreach($sales as $sale)
                                    <option value="{{ $sale->id }}" @selected((int) old('sale_id') === (int) $sale->id)>{{ $sale->reference_no }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="my-4">
            <button type="submit" class="btn btn-info"><i class="ti ti-device-floppy"></i> {{ __('Créer le ticket') }}</button>
        </div>
    </form>
</section>
@endsection

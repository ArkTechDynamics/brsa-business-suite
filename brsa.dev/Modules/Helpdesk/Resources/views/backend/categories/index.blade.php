@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-category"></i> {{ __('Catégories de tickets') }}</h4>
            <small class="text-muted">{{ __('Catégorisation et rattachement aux politiques SLA') }}</small>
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
                <div class="card-header"><strong>{{ $editing ? __('Modifier la catégorie') : __('Nouvelle catégorie') }}</strong></div>
                <div class="card-body">
                    <form method="POST" action="{{ $editing ? route('helpdesk.categories.update', $editing) : route('helpdesk.categories.store') }}">
                        @csrf
                        @if($editing) @method('PUT') @endif
                        <div class="mb-2">
                            <label class="form-label">{{ __('Nom') }} *</label>
                            <input type="text" name="name" class="form-control" required maxlength="120"
                                   value="{{ old('name', $editing?->name) }}">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('Slug') }}</label>
                            <input type="text" name="slug" class="form-control" maxlength="120"
                                   value="{{ old('slug', $editing?->slug) }}" placeholder="{{ __('Généré depuis le nom si vide') }}">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('Catégorie parente') }}</label>
                            <select name="parent_id" class="form-control">
                                <option value="">{{ __('— Aucune —') }}</option>
                                @foreach($parents as $parent)
                                    @if(!$editing || $parent->id !== $editing->id)
                                        <option value="{{ $parent->id }}" @selected((int) old('parent_id', $editing?->parent_id) === (int) $parent->id)>{{ $parent->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('Politique SLA') }}</label>
                            <select name="sla_policy_id" class="form-control">
                                <option value="">{{ __('— Politique par défaut —') }}</option>
                                @foreach($policies as $policy)
                                    <option value="{{ $policy->id }}" @selected((int) old('sla_policy_id', $editing?->sla_policy_id) === (int) $policy->id)>{{ $policy->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('Description') }}</label>
                            <textarea name="description" rows="2" class="form-control">{{ old('description', $editing?->description) }}</textarea>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label">{{ __('Ordre') }}</label>
                                <input type="number" min="0" name="sort_order" class="form-control" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}">
                            </div>
                            <div class="col-6 d-flex align-items-end">
                                <div class="form-check">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="category-active"
                                           @checked((bool) old('is_active', $editing?->is_active ?? true))>
                                    <label class="form-check-label" for="category-active">{{ __('Active') }}</label>
                                </div>
                            </div>
                        </div>
                        <button class="btn btn-info w-100"><i class="ti ti-device-floppy"></i> {{ $editing ? __('Mettre à jour') : __('Créer') }}</button>
                        @if($editing)
                            <a href="{{ route('helpdesk.categories.index') }}" class="btn btn-light w-100 mt-2">{{ __('Annuler') }}</a>
                        @endif
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><strong>{{ __('Liste des catégories') }}</strong></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Nom') }}</th>
                                    <th>{{ __('Parent') }}</th>
                                    <th>{{ __('SLA') }}</th>
                                    <th>{{ __('Tickets') }}</th>
                                    <th>{{ __('Active') }}</th>
                                    <th>{{ __('Ordre') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($categories as $category)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $category->name }}</div>
                                        <div class="text-muted small">{{ $category->slug }}</div>
                                    </td>
                                    <td>{{ $category->parent?->name ?: '—' }}</td>
                                    <td>{{ $category->slaPolicy?->name ?: '—' }}</td>
                                    <td><span class="badge bg-light text-dark">{{ (int) $category->tickets_count }}</span></td>
                                    <td>
                                        @if($category->is_active)
                                            <span class="badge bg-success">{{ __('Oui') }}</span>
                                        @else
                                            <span class="badge bg-secondary">{{ __('Non') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ (int) $category->sort_order }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('helpdesk.categories.index', ['edit' => $category->id]) }}" class="btn btn-sm btn-outline-secondary">
                                            <i class="ti ti-edit"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Aucune catégorie.') }}</td></tr>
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

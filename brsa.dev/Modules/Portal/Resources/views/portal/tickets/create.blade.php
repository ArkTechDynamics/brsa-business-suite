@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    @include('portal::portal.partials.nav')
    @include('portal::portal.partials.flash')

    <div class="mb-3">
        <a href="{{ route('portal.tickets.index') }}" class="small text-muted"><i class="ti ti-arrow-left"></i> {{ __('Retour aux tickets') }}</a>
        <h4 class="mb-0 mt-1"><i class="ti ti-plus"></i> {{ __('Nouveau ticket') }}</h4>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('portal.tickets.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label for="subject">{{ __('Sujet') }} <span class="text-danger">*</span></label>
                        <input id="subject" type="text" name="subject" value="{{ old('subject') }}" maxlength="191" class="form-control" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="category_id">{{ __('Catégorie') }}</label>
                        <select id="category_id" name="category_id" class="form-control">
                            <option value="">{{ __('Non précisée') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="priority">{{ __('Priorité') }}</label>
                        <select id="priority" name="priority" class="form-control">
                            @foreach ($priorities as $key => $label)
                                <option value="{{ $key }}" @selected(old('priority', 'medium') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 mb-3">
                        <label for="description">{{ __('Description') }} <span class="text-danger">*</span></label>
                        <textarea id="description" name="description" rows="6" maxlength="10000" class="form-control" required>{{ old('description') }}</textarea>
                        <small class="text-muted">{{ __('Décrivez votre demande, le dossier ou la facture concernée.') }}</small>
                    </div>
                </div>
                <button type="submit" class="btn btn-info"><i class="ti ti-send"></i> {{ __('Envoyer le ticket') }}</button>
            </form>
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-tags"></i> {{ __('Tags documentaires') }}</h4>
            <small class="text-muted">{{ __('Étiquettes transverses pour classer et filtrer les documents') }}</small>
        </div>
        <a href="{{ route('dms.documents.index') }}" class="btn btn-light">{{ __('Explorateur') }}</a>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Tag') }}</th>
                                    <th>{{ __('Couleur') }}</th>
                                    <th>{{ __('Documents') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($tags as $tag)
                                    <tr>
                                        <td><span class="badge bg-light text-dark">{{ $tag->name }}</span></td>
                                        <td>{{ $tag->color ?: '—' }}</td>
                                        <td>{{ (int) $tag->documents_count }}</td>
                                        <td class="text-end">
                                            <form action="{{ route('dms.tags.destroy', $tag) }}" method="POST"
                                                  onsubmit="return confirm('{{ __('Supprimer ce tag ? Il sera retiré de tous les documents.') }}')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger"><i class="ti ti-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">{{ __('Aucun tag.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><strong>{{ __('Nouveau tag') }}</strong></div>
                <div class="card-body">
                    <form action="{{ route('dms.tags.store') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-12">
                            <label class="form-label">{{ __('Nom') }} *</label>
                            <input type="text" name="name" required maxlength="60" value="{{ old('name') }}" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Couleur') }}</label>
                            <input type="text" name="color" maxlength="20" value="{{ old('color') }}" class="form-control" placeholder="primary, success…">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-info w-100"><i class="ti ti-plus"></i> {{ __('Créer le tag') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

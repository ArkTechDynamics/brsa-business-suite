@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-0"><i class="ti ti-versions"></i> {{ __('Versions du document') }}</h4>
            <small class="text-muted">{{ $document->title }}</small>
        </div>
        <a href="{{ route('dms.documents.show', $document) }}" class="btn btn-light">{{ __('Retour à la fiche') }}</a>
    </div>

    @if(session('message'))
        <div class="alert alert-success">{{ session('message') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            @if($canUpload)
                <form action="{{ route('dms.documents.versions.store', $document) }}" method="POST" enctype="multipart/form-data" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-5">
                        <input type="file" name="file" required class="form-control form-control-sm">
                    </div>
                    <div class="col-md-5">
                        <input type="text" name="change_note" maxlength="255" class="form-control form-control-sm" placeholder="{{ __('Note de version (optionnelle)') }}">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-sm btn-info w-100"><i class="ti ti-upload"></i> {{ __('Nouvelle version') }}</button>
                    </div>
                </form>
                <hr>
            @endif

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('Version') }}</th>
                            <th>{{ __('Fichier') }}</th>
                            <th>{{ __('Taille') }}</th>
                            <th>{{ __('SHA-256') }}</th>
                            <th>{{ __('Note') }}</th>
                            <th>{{ __('Par') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($versions as $version)
                            <tr>
                                <td>
                                    v{{ $version->version }}
                                    @if((int) $version->version === (int) $document->version)
                                        <span class="badge bg-success">{{ __('Courante') }}</span>
                                    @endif
                                </td>
                                <td class="text-truncate" style="max-width: 220px">{{ $version->original_name }}</td>
                                <td>{{ $version->humanSize() }}</td>
                                <td class="font-monospace small">{{ substr($version->sha256, 0, 16) }}…</td>
                                <td>{{ $version->change_note ?: '—' }}</td>
                                <td>{{ $version->uploader?->name ?: '—' }}</td>
                                <td>{{ $version->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="text-end">
                                    @can('dms-documents-download')
                                        <a href="{{ route('dms.documents.versions.download', [$document, $version]) }}" class="btn btn-sm btn-outline-secondary">
                                            <i class="ti ti-download"></i>
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Aucune version.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $versions->links() }}
        </div>
    </div>
</section>
@endsection

@extends('backend.layout.main')

@section('content')
<section class="container-fluid">
    @include('portal::portal.partials.nav')
    @include('portal::portal.partials.flash')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-0"><i class="ti ti-folder"></i> {{ __('Mes documents') }}</h4>
            <small class="text-muted">{{ __('Documents mis à disposition par BRSA (GED)') }}</small>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Titre') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Fichier') }}</th>
                            <th>{{ __('Taille') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($documents as $document)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $document->title }}</div>
                                    @if ($document->description)
                                        <div class="small text-muted">{{ \Illuminate\Support\Str::limit($document->description, 90) }}</div>
                                    @endif
                                </td>
                                <td>{{ $document->typeLabel() }}</td>
                                <td>{{ $document->original_name }}</td>
                                <td>{{ $document->humanSize() }}</td>
                                <td>{{ $document->created_at?->format('d/m/Y') ?: '—' }}</td>
                                <td class="text-right">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('portal.documents.download', $document->id) }}">
                                        <i class="ti ti-download"></i> {{ __('Télécharger') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">{{ __('Aucun document disponible pour le moment.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($documents->hasPages())
            <div class="card-footer">{{ $documents->links() }}</div>
        @endif
    </div>
</section>
@endsection

@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $documents */
@endphp
<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <th>{{ __('Titre') }}</th>
                <th>{{ __('Dossier') }}</th>
                <th>{{ __('Type') }}</th>
                <th>{{ __('Confidentialité') }}</th>
                <th>{{ __('Version') }}</th>
                <th>{{ __('Taille') }}</th>
                <th>{{ __('Expiration') }}</th>
                <th>{{ __('Statut') }}</th>
                <th class="text-end">{{ __('Action') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($documents as $document)
                <tr>
                    <td>
                        <a href="{{ route('dms.documents.show', $document) }}" class="fw-semibold">
                            {{ $document->title }}
                        </a>
                        <div class="text-muted small text-truncate" style="max-width: 260px">
                            {{ $document->original_name }}
                        </div>
                        @if($document->tags->isNotEmpty())
                            <div class="mt-1">
                                @foreach($document->tags as $tag)
                                    <span class="badge bg-light text-dark">{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td>{{ $document->folder?->name ?: '—' }}</td>
                    <td><span class="badge bg-light text-dark">{{ $document->typeLabel() }}</span></td>
                    <td>
                        <span class="badge bg-{{ $document->confidentialityEnum()->color() }}">
                            {{ $document->confidentialityEnum()->label() }}
                        </span>
                    </td>
                    <td>v{{ (int) $document->version }}</td>
                    <td>{{ $document->humanSize() }}</td>
                    <td>
                        @if($document->expires_at)
                            <span class="{{ $document->expires_at->isPast() ? 'text-danger fw-semibold' : 'text-muted' }}">
                                {{ $document->expires_at->format('d/m/Y') }}
                            </span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge bg-{{ $document->statusEnum()->color() }}">
                            {{ $document->statusEnum()->label() }}
                        </span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('dms.documents.show', $document) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Voir') }}">
                            <i class="ti ti-eye"></i>
                        </a>
                        @can('dms-documents-download')
                            <a href="{{ route('dms.documents.download', $document) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Télécharger') }}">
                                <i class="ti ti-download"></i>
                            </a>
                        @endcan
                        @can('dms-documents-edit')
                            <a href="{{ route('dms.documents.edit', $document) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Modifier') }}">
                                <i class="ti ti-edit"></i>
                            </a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">{{ __('Aucun document ne correspond à votre recherche.') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $documents->links() }}

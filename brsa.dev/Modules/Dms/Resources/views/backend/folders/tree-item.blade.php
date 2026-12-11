@php
    $isSelected = $selectedFolder && (int) $selectedFolder->id === (int) $folder->id;
@endphp
<li class="mb-1">
    <a href="{{ route('dms.documents.index', ['folder' => $folder->id]) }}"
       class="d-flex justify-content-between align-items-center text-decoration-none {{ $isSelected ? 'fw-bold text-primary' : 'text-dark' }}">
        <span class="text-truncate">
            <i class="ti ti-folder{{ $isSelected ? '-filled' : '' }}"></i>
            {{ $folder->name }}
        </span>
        <span class="badge bg-light text-muted">{{ (int) ($folder->documents_count ?? 0) }}</span>
    </a>
    @if($folder->childrenRecursive->isNotEmpty())
        <ul class="list-unstyled ms-3 mt-1">
            @foreach($folder->childrenRecursive as $child)
                @include('dms::backend.folders.tree-item', ['folder' => $child, 'selectedFolder' => $selectedFolder])
            @endforeach
        </ul>
    @endif
</li>

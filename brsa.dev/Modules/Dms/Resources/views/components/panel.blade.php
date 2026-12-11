@props(['model', 'roles' => []])

@php
    $dmsUser = auth()->user();
    $dmsKey = \Modules\Dms\Support\MorphTypes::linkableKeyForClass($model->getMorphClass());
    $dmsLinks = \Modules\Dms\Entities\DocumentLink::query()
        ->where('linkable_type', $model->getMorphClass())
        ->where('linkable_id', $model->getKey())
        ->when(! empty($roles), fn ($query) => $query->whereIn('link_role', (array) $roles))
        ->with('document')
        ->latest('id')
        ->get()
        ->filter(fn ($link) => $link->document !== null
            && $dmsUser !== null
            && app(\Modules\Dms\Services\DocumentAccessService::class)->canView($dmsUser, $link->document));
@endphp

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong><i class="ti ti-folder"></i> {{ __('Documents') }}</strong>
        @if($dmsKey && $dmsUser && $dmsUser->can('dms-documents-upload'))
            <a href="{{ route('dms.documents.create', ['linkable_type' => $dmsKey, 'linkable_id' => $model->getKey()]) }}"
               class="btn btn-sm btn-outline-primary">
                <i class="ti ti-upload"></i> {{ __('Ajouter') }}
            </a>
        @endif
    </div>
    <div class="card-body">
        <ul class="list-unstyled mb-0">
            @forelse($dmsLinks as $dmsLink)
                <li class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                    <div class="text-truncate">
                        <a href="{{ route('dms.documents.show', $dmsLink->document) }}">{{ $dmsLink->document->title }}</a>
                        @if($dmsLink->link_role)
                            <span class="badge bg-light text-dark">{{ config('dms.link_roles.' . $dmsLink->link_role, $dmsLink->link_role) }}</span>
                        @endif
                        <small class="text-muted d-block">
                            {{ $dmsLink->document->original_name }} · v{{ (int) $dmsLink->document->version }}
                        </small>
                    </div>
                    @if($dmsUser && $dmsUser->can('dms-documents-download'))
                        <a href="{{ route('dms.documents.download', $dmsLink->document) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-download"></i>
                        </a>
                    @endif
                </li>
            @empty
                <li class="text-muted text-center py-2">{{ __('Aucun document attaché.') }}</li>
            @endforelse
        </ul>
    </div>
</div>

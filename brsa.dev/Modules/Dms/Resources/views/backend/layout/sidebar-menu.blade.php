@can('module.dms.access')
<li>
    <a href="#dms" aria-expanded="false" data-toggle="collapse">
        <i class="ti ti-folder"></i><span>{{ __('Documents') }}</span>
    </a>
    <ul id="dms" class="collapse list-unstyled">
        @can('dms-documents-index')
        <li><a href="{{ route('dms.documents.index') }}">{{ __('Explorateur GED') }}</a></li>
        @endcan
        @can('dms-documents-upload')
        <li><a href="{{ route('dms.documents.create') }}">{{ __('Nouveau document') }}</a></li>
        @endcan
        @can('dms-tags-manage')
        <li><a href="{{ route('dms.tags.index') }}">{{ __('Tags') }}</a></li>
        @endcan
        @can('dms-audit-view')
        <li><a href="{{ route('dms.activity.index') }}">{{ __('Journal GED') }}</a></li>
        @endcan
        @can('dms-settings-manage')
        <li><a href="{{ route('dms.settings.index') }}">{{ __('Paramètres GED') }}</a></li>
        @endcan
    </ul>
</li>
@endcan

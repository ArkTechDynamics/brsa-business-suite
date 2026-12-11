<li>
    <a href="#transit" aria-expanded="false" data-toggle="collapse">
        <i class="ti ti-ship"></i><span>Transit</span>
    </a>
    <ul id="transit" class="collapse list-unstyled">
        @can('transit-dossiers-index')
        <li>
            <a href="{{ route('transit.dossiers.index') }}">{{ __('Dossiers de transit') }}</a>
        </li>
        @endcan
        @can('transit-dossiers-add')
        <li>
            <a href="{{ route('transit.dossiers.create') }}">{{ __('Nouveau dossier') }}</a>
        </li>
        @endcan
    </ul>
</li>

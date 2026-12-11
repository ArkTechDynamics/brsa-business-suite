<li>
    <a href="#construction" aria-expanded="false" data-toggle="collapse">
        <i class="ti ti-building"></i><span>{{ __('Chantiers BTP') }}</span>
    </a>
    <ul id="construction" class="collapse list-unstyled">
        @can('construction-site-view')
        <li>
            <a href="{{ route('construction.dashboard') }}">{{ __('Tableau de bord BTP') }}</a>
        </li>
        <li>
            <a href="{{ route('construction.sites.index') }}">{{ __('Chantiers') }}</a>
        </li>
        @endcan
        @can('construction-variation-order-manage')
        <li>
            <a href="{{ route('construction.variation-orders.index') }}">{{ __('Avenants') }}</a>
        </li>
        @endcan
        @can('construction-report-view')
        <li>
            <a href="{{ route('construction.reports.margin') }}">{{ __('Marge par chantier') }}</a>
        </li>
        <li>
            <a href="{{ route('construction.reports.progress') }}">{{ __('Avancement des chantiers') }}</a>
        </li>
        @endcan
        @can('construction-settings-manage')
        <li>
            <a href="{{ route('construction.settings.index') }}">{{ __('Paramètres BTP') }}</a>
        </li>
        @endcan
    </ul>
</li>

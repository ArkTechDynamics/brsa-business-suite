<li class="{{ request()->is('crm*') ? 'active' : '' }}">
    <a href="#crm" aria-expanded="{{ request()->is('crm*') ? 'true' : 'false' }}" data-toggle="collapse">
        <i class="ti ti-users"></i><span>CRM</span>
    </a>
    <ul id="crm" class="collapse list-unstyled {{ request()->is('crm*') ? 'show' : '' }}">
        <li>
            <a class="{{ request()->routeIs('crm.dashboard') ? 'active' : '' }}"
               href="{{ route('crm.dashboard') }}">{{ __('Tableau de bord CRM') }}</a>
        </li>
        @can('crm-opportunity-view')
        <li>
            <a class="{{ request()->routeIs('crm.pipeline.*') ? 'active' : '' }}"
               href="{{ route('crm.pipeline.index') }}">{{ __('Pipeline') }}</a>
        </li>
        @endcan
        @can('crm-lead-view')
        <li>
            <a class="{{ request()->routeIs('crm.leads.*') ? 'active' : '' }}"
               href="{{ route('crm.leads.index') }}">{{ __('Prospects') }}</a>
        </li>
        @endcan
        @can('crm-opportunity-view')
        <li>
            <a class="{{ request()->routeIs('crm.opportunities.*') ? 'active' : '' }}"
               href="{{ route('crm.opportunities.index') }}">{{ __('Opportunités') }}</a>
        </li>
        @endcan
        @can('crm-activity-manage')
        <li>
            <a class="{{ request()->routeIs('crm.activities.*') ? 'active' : '' }}"
               href="{{ route('crm.activities.index') }}">{{ __('Activités') }}</a>
        </li>
        @endcan
        @can('crm-report-view')
        <li>
            <a class="{{ request()->routeIs('crm.reports.*') ? 'active' : '' }}"
               href="{{ route('crm.reports.index') }}">{{ __('Rapports') }}</a>
        </li>
        @endcan
        @can('crm-settings-manage')
        <li>
            <a class="{{ request()->routeIs('crm.settings.*') ? 'active' : '' }}"
               href="{{ route('crm.settings.index') }}">{{ __('Paramètres CRM') }}</a>
        </li>
        @endcan
    </ul>
</li>

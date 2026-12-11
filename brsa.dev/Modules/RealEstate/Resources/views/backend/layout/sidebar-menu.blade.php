<li>
    <a href="#realestate" aria-expanded="{{ request()->is('real-estate*') ? 'true' : 'false' }}" data-toggle="collapse">
        <i class="ti ti-building-community"></i><span>Immobilier</span>
    </a>
    <ul id="realestate" class="collapse list-unstyled {{ request()->is('real-estate*') ? 'show' : '' }}">
        <li><a class="{{ request()->routeIs('realestate.dashboard') ? 'active' : '' }}" href="{{ route('realestate.dashboard') }}">{{ __('Tableau de bord') }}</a></li>
        @can('realestate-owner-manage')
        <li><a class="{{ request()->routeIs('realestate.owners.*') ? 'active' : '' }}" href="{{ route('realestate.owners.index') }}">{{ __('Propriétaires') }}</a></li>
        @endcan
        @can('realestate-property-view')
        <li><a class="{{ request()->routeIs('realestate.properties.*', 'realestate.units.*') ? 'active' : '' }}" href="{{ route('realestate.properties.index') }}">{{ __('Biens et lots') }}</a></li>
        @endcan
        @can('realestate-tenant-manage')
        <li><a class="{{ request()->routeIs('realestate.tenants.*') ? 'active' : '' }}" href="{{ route('realestate.tenants.index') }}">{{ __('Locataires') }}</a></li>
        @endcan
        @can('realestate-lease-view')
        <li><a class="{{ request()->routeIs('realestate.leases.*') ? 'active' : '' }}" href="{{ route('realestate.leases.index') }}">{{ __('Baux') }}</a></li>
        @endcan
        @can('realestate-rent-view')
        <li><a class="{{ request()->routeIs('realestate.rents.*') ? 'active' : '' }}" href="{{ route('realestate.rents.index') }}">{{ __('Loyers et quittances') }}</a></li>
        @endcan
        @can('realestate-mandate-manage')
        <li><a class="{{ request()->routeIs('realestate.mandates.*') ? 'active' : '' }}" href="{{ route('realestate.mandates.index') }}">{{ __('Mandats') }}</a></li>
        @endcan
        @can('realestate-inspection-manage')
        <li><a class="{{ request()->routeIs('realestate.inspections.*') ? 'active' : '' }}" href="{{ route('realestate.inspections.index') }}">{{ __('États des lieux') }}</a></li>
        @endcan
        @can('realestate-maintenance-manage')
        <li><a class="{{ request()->routeIs('realestate.maintenance.*') ? 'active' : '' }}" href="{{ route('realestate.maintenance.index') }}">{{ __('Maintenance') }}</a></li>
        @endcan
        @can('realestate-owner-statement-manage')
        <li><a class="{{ request()->routeIs('realestate.owner-statements.*') ? 'active' : '' }}" href="{{ route('realestate.owner-statements.index') }}">{{ __('Relevés propriétaires') }}</a></li>
        @endcan
        @can('realestate-commission-view')
        <li><a class="{{ request()->routeIs('realestate.commissions.*') ? 'active' : '' }}" href="{{ route('realestate.commissions.index') }}">{{ __('Commissions') }}</a></li>
        @endcan
        @can('realestate-property-view')
        <li><a class="{{ request()->routeIs('realestate.sale-deals.*') ? 'active' : '' }}" href="{{ route('realestate.sale-deals.index') }}">{{ __('Ventes de biens') }}</a></li>
        @endcan
        @can('realestate-report-view')
        <li><a class="{{ request()->routeIs('realestate.reports.*') ? 'active' : '' }}" href="{{ route('realestate.reports.index') }}">{{ __('Rapports') }}</a></li>
        @endcan
        @can('realestate-settings-manage')
        <li><a class="{{ request()->routeIs('realestate.settings.*') ? 'active' : '' }}" href="{{ route('realestate.settings.index') }}">{{ __('Paramètres immobilier') }}</a></li>
        @endcan
    </ul>
</li>

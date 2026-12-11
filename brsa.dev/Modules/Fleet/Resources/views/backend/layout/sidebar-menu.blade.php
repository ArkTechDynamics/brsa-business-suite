<li>
    <a href="#fleet" aria-expanded="false" data-toggle="collapse">
        <i class="ti ti-truck"></i><span>Flotte</span>
    </a>
    <ul id="fleet" class="collapse list-unstyled">
        @can('fleet-vehicle-view')
        <li>
            <a href="{{ route('fleet.dashboard') }}">{{ __('Tableau de bord') }}</a>
        </li>
        <li>
            <a href="{{ route('fleet.vehicles.index') }}">{{ __('Véhicules') }}</a>
        </li>
        <li>
            <a href="{{ route('fleet.telematics.index') }}">{{ __('Télématique') }}</a>
        </li>
        @endcan
        @can('fleet-driver-manage')
        <li>
            <a href="{{ route('fleet.drivers.index') }}">{{ __('Chauffeurs') }}</a>
        </li>
        @endcan
        @can('fleet-assignment-manage')
        <li>
            <a href="{{ route('fleet.assignments.index') }}">{{ __('Affectations') }}</a>
        </li>
        @endcan
        @can('fleet-fuel-manage')
        <li>
            <a href="{{ route('fleet.fuel.index') }}">{{ __('Carburant') }}</a>
        </li>
        @endcan
        @can('fleet-maintenance-view')
        <li>
            <a href="{{ route('fleet.maintenance.index') }}">{{ __('Entretien') }}</a>
        </li>
        @endcan
        @can('fleet-incident-manage')
        <li>
            <a href="{{ route('fleet.incidents.index') }}">{{ __('Incidents') }}</a>
        </li>
        @endcan
        @can('fleet-report-view')
        <li>
            <a href="{{ route('fleet.reports.costs') }}">{{ __('Rapports') }}</a>
        </li>
        @endcan
        @can('fleet-settings-manage')
        <li>
            <a href="{{ route('fleet.settings.index') }}">{{ __('Paramètres') }}</a>
        </li>
        @endcan
    </ul>
</li>

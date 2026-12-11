<li>
    <a href="#helpdesk" aria-expanded="false" data-toggle="collapse">
        <i class="ti ti-headset"></i><span>Support</span>
    </a>
    <ul id="helpdesk" class="collapse list-unstyled">
        @can('module.helpdesk.access')
        <li>
            <a href="{{ route('helpdesk.dashboard') }}">{{ __('Tableau de bord support') }}</a>
        </li>
        @endcan
        @can('helpdesk-ticket-view')
        <li>
            <a href="{{ route('helpdesk.tickets.index') }}">{{ __('Tickets') }}</a>
        </li>
        @endcan
        @can('helpdesk-ticket-create')
        <li>
            <a href="{{ route('helpdesk.tickets.create') }}">{{ __('Nouveau ticket') }}</a>
        </li>
        @endcan
        @can('helpdesk-ticket-manage')
        <li>
            <a href="{{ route('helpdesk.categories.index') }}">{{ __('Catégories') }}</a>
        </li>
        @endcan
        @can('helpdesk-sla-manage')
        <li>
            <a href="{{ route('helpdesk.sla.index') }}">{{ __('Politiques SLA') }}</a>
        </li>
        @endcan
        @can('helpdesk-kb-view')
        <li>
            <a href="{{ route('helpdesk.kb.index') }}">{{ __('Base de connaissances') }}</a>
        </li>
        @endcan
        @can('helpdesk-report-view')
        <li>
            <a href="{{ route('helpdesk.reports.index') }}">{{ __('Rapports support') }}</a>
        </li>
        @endcan
        @can('helpdesk-settings-manage')
        <li>
            <a href="{{ route('helpdesk.settings.index') }}">{{ __('Paramètres support') }}</a>
        </li>
        @endcan
    </ul>
</li>

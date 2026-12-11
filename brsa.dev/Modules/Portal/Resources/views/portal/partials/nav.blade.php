<div class="card mb-3 portal-nav-card">
    <div class="card-body py-2">
        <ul class="nav nav-pills flex-wrap gap-2">
            @php
                $portalNavItems = [
                    ['route' => 'portal.dashboard', 'match' => 'portal.dashboard', 'icon' => 'ti-home', 'label' => __('Tableau de bord')],
                    ['route' => 'portal.transit.index', 'match' => 'portal.transit.*', 'icon' => 'ti-ship', 'label' => __('Dossiers')],
                    ['route' => 'portal.invoices.index', 'match' => 'portal.invoices.*', 'icon' => 'ti-file-invoice', 'label' => __('Factures')],
                    ['route' => 'portal.payments.index', 'match' => 'portal.payments.*', 'icon' => 'ti-credit-card', 'label' => __('Paiements')],
                    ['route' => 'portal.documents.index', 'match' => 'portal.documents.*', 'icon' => 'ti-folder', 'label' => __('Documents')],
                    ['route' => 'portal.tickets.index', 'match' => 'portal.tickets.*', 'icon' => 'ti-headset', 'label' => __('Support')],
                    ['route' => 'portal.profile.edit', 'match' => 'portal.profile.*', 'icon' => 'ti-user', 'label' => __('Profil')],
                ];
            @endphp
            @foreach ($portalNavItems as $item)
                @if (\Illuminate\Support\Facades\Route::has($item['route']))
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 {{ request()->routeIs($item['match']) ? 'active' : '' }}"
                           href="{{ route($item['route']) }}">
                            <i class="ti {{ $item['icon'] }}"></i> {{ $item['label'] }}
                        </a>
                    </li>
                @endif
            @endforeach
        </ul>
    </div>
</div>

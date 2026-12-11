@can('module.portal.access')
    @if ((int) optional(Auth::user())->role_id === 5)
        <li>
            <a class="{{ request()->is('portal*') ? 'active' : '' }}" href="{{ route('portal.dashboard') }}">
                <i class="ti ti-user-circle"></i><span>{{ __('Portail client') }}</span>
            </a>
        </li>
    @endif
@endcan

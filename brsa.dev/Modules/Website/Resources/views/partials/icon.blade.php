@php
    $class = $class ?? 'icon';
@endphp
<svg class="{{ $class }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
@switch($name)
    @case('transit')
        <path d="M3 13h18l-2.2 5.2a2 2 0 0 1-1.8 1.3H7a2 2 0 0 1-1.8-1.3L3 13Z"/>
        <path d="M5 13V9a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v4"/>
        <path d="M9 7V5h6v2"/>
        <path d="M3 21h18"/>
        @break
    @case('logistics')
        <path d="M3 6h10v10H3z"/>
        <path d="M13 9h4l4 4v3h-8"/>
        <circle cx="7" cy="18.5" r="1.8"/>
        <circle cx="17.5" cy="18.5" r="1.8"/>
        <path d="M8.8 18.5h6.9"/>
        @break
    @case('realestate')
        <path d="M4 21V6l8-3 8 3v15"/>
        <path d="M2.5 21h19"/>
        <path d="M9.5 21v-4.5h5V21"/>
        <path d="M8 9h2M14 9h2M8 12.5h2M14 12.5h2"/>
        @break
    @case('construction')
        <path d="M3 21h18"/>
        <path d="M6 21V4h11"/>
        <path d="M6 4h14"/>
        <path d="M17 4v5"/>
        <path d="M14 9h6v3h-6z"/>
        <path d="M9 21v-5h6v5"/>
        @break
    @case('commerce')
        <circle cx="12" cy="12" r="9"/>
        <path d="M3 12h18"/>
        <path d="M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3Z"/>
        @break
    @case('consulting')
        <circle cx="12" cy="12" r="9"/>
        <path d="m15.5 8.5-2 5-5 2 2-5 5-2Z"/>
        @break
    @case('hrfinance')
        <rect x="3" y="7" width="18" height="13" rx="2"/>
        <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
        <path d="M7 15l3-3 3 2 4-4"/>
        @break
    @case('rocket')
        <path d="M14.5 4.5c2.6-1 5-1 5-1s0 2.4-1 5L12 15l-3-3 5.5-7.5Z"/>
        <circle cx="14.5" cy="9.5" r="1.5"/>
        <path d="M9 12l-3 1-1 3 3-1"/>
        <path d="M12 15l-1 3-3 1 1-3"/>
        <path d="M5 19c1.5-1.5 3-2 4-2"/>
        @break
    @case('business')
        <rect x="3" y="7" width="18" height="13" rx="2"/>
        <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
        <path d="M3 12h18"/>
        <path d="M10 12v2h4v-2"/>
        @break
    @case('enterprise')
        <path d="M3 21h18"/>
        <path d="M5 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/>
        <path d="M15 9h3a1 1 0 0 1 1 1v11"/>
        <path d="M8 7h2M8 11h2M8 15h2M12 7h1M12 11h1M12 15h1"/>
        @break
    @case('crm')
        <circle cx="9" cy="8" r="3"/>
        <path d="M3 20a6 6 0 0 1 12 0"/>
        <path d="M16 5a3 3 0 0 1 0 6"/>
        <path d="M18 14a5 5 0 0 1 3 5"/>
        @break
    @case('finance')
        <path d="M4 19V5"/>
        <path d="M4 19h16"/>
        <path d="M7 15l3-4 3 2 4-6"/>
        <circle cx="17" cy="7" r="1"/>
        @break
    @case('invoicing')
        <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/>
        <path d="M9 8h6M9 12h6M9 16h3"/>
        @break
    @case('purchasing')
        <circle cx="9" cy="20" r="1.4"/>
        <circle cx="18" cy="20" r="1.4"/>
        <path d="M3 4h2l2.5 11.5a2 2 0 0 0 2 1.5h7.5a2 2 0 0 0 2-1.6L21 8H6"/>
        @break
    @case('inventory')
        <path d="M3 8l9-4 9 4-9 4-9-4Z"/>
        <path d="M3 8v8l9 4 9-4V8"/>
        <path d="M12 12v8"/>
        @break
    @case('projects')
        <rect x="3" y="4" width="5" height="16" rx="1"/>
        <rect x="10" y="4" width="5" height="10" rx="1"/>
        <rect x="17" y="4" width="4" height="13" rx="1"/>
        @break
    @case('hr')
        <rect x="3" y="5" width="18" height="14" rx="2"/>
        <circle cx="9" cy="11" r="2"/>
        <path d="M6 16c.5-1.5 1.6-2.2 3-2.2s2.5.7 3 2.2"/>
        <path d="M15 10h3M15 14h3"/>
        @break
    @case('dms')
        <path d="M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6Z"/>
        <path d="M3 10h18"/>
        @break
    @case('helpdesk')
        <path d="M4 13a8 8 0 0 1 16 0"/>
        <rect x="2.5" y="13" width="4" height="6" rx="1.5"/>
        <rect x="17.5" y="13" width="4" height="6" rx="1.5"/>
        <path d="M19.5 19a3.5 3.5 0 0 1-3.5 3h-2"/>
        @break
    @case('bi')
        <path d="M4 20V4"/>
        <path d="M4 20h16"/>
        <path d="M8 20v-5M12.5 20v-9M17 20V8"/>
        @break
    @case('workflow')
        <rect x="3" y="3" width="6" height="6" rx="1.5"/>
        <rect x="15" y="15" width="6" height="6" rx="1.5"/>
        <rect x="15" y="3" width="6" height="6" rx="1.5"/>
        <path d="M9 6h6M6 9v6a3 3 0 0 0 3 3h6"/>
        @break
    @case('fleet')
        <path d="M4 17V13l2-5h12l2 5v4"/>
        <path d="M6 8l1.5-3h9L18 8"/>
        <path d="M4 17h16"/>
        <circle cx="7.5" cy="17" r="1.8"/>
        <circle cx="16.5" cy="17" r="1.8"/>
        <path d="M9.3 17h5.4"/>
        @break
    @case('check')
        <path d="m4.5 12.5 5 5L20 6.5"/>
        @break
    @case('arrow-right')
        <path d="M4 12h16M13 5l7 7-7 7"/>
        @break
    @case('arrow-up')
        <path d="M12 20V4M5 11l7-7 7 7"/>
        @break
    @case('arrow-up-right')
        <path d="M7 17 17 7M8 7h9v9"/>
        @break
    @case('chevron-down')
        <path d="m5 9 7 7 7-7"/>
        @break
    @case('menu')
        <path d="M4 7h16M4 12h16M4 17h16"/>
        @break
    @case('close')
        <path d="M6 6l12 12M18 6 6 18"/>
        @break
    @case('mail')
        <rect x="3" y="5" width="18" height="14" rx="2"/>
        <path d="m3 7 9 6 9-6"/>
        @break
    @case('phone')
        <path d="M5 3h4l2 5-2.5 1.5a14 14 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2.2 2A18 18 0 0 1 3 5.2 2 2 0 0 1 5 3Z"/>
        @break
    @case('pin')
        <path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/>
        <circle cx="12" cy="9" r="2.5"/>
        @break
    @case('clock')
        <circle cx="12" cy="12" r="9"/>
        <path d="M12 7v5l3 2"/>
        @break
    @case('quote')
        <path d="M10 7H6a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h2v1c0 2-1 3.5-3 4.5"/>
        <path d="M21 7h-4a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h2v1c0 2-1 3.5-3 4.5"/>
        @break
    @case('plus')
        <path d="M12 5v14M5 12h14"/>
        @break
    @case('minus')
        <path d="M5 12h14"/>
        @break
    @case('star')
        <path d="m12 3 2.7 5.7 6.3.8-4.6 4.3 1.2 6.2-5.6-3-5.6 3 1.2-6.2L3 9.5l6.3-.8L12 3Z"/>
        @break
    @case('shield')
        <path d="M12 3l8 3v6c0 4.5-3.4 7.7-8 9-4.6-1.3-8-4.5-8-9V6l8-3Z"/>
        <path d="m8.5 12 2.5 2.5 4.5-5"/>
        @break
    @case('spark')
        <path d="m12 2 2.2 6.3L21 10l-6.8 1.7L12 18l-2.2-6.3L3 10l6.8-1.7L12 2Z"/>
        <path d="M18.5 16.5l.5 1.5 1.5.5-1.5.5-.5 1.5-.5-1.5-1.5-.5 1.5-.5.5-1.5Z"/>
        @break
    @case('layers')
        <path d="m12 3 9 5-9 5-9-5 9-5Z"/>
        <path d="m3 13 9 5 9-5"/>
        <path d="m3 18 9 5 9-5"/>
        @break
    @case('globe')
        <circle cx="12" cy="12" r="9"/>
        <path d="M3 12h18"/>
        <path d="M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3Z"/>
        @break
    @case('cloud')
        <path d="M7 18a4 4 0 0 1-.7-7.9A5.5 5.5 0 0 1 17 8.5 3.8 3.8 0 0 1 17.5 18H7Z"/>
        @break
    @default
        <path d="M12 3l9 9-9 9-9-9 9-9Z"/>
@endswitch
</svg>

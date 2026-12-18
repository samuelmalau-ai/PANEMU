@props(['name'])

<svg
    data-icon="{{ $name }}"
    {{ $attributes->merge([
        'viewBox' => '0 0 24 24',
        'fill' => 'none',
        'stroke' => 'currentColor',
        'stroke-width' => '1.8',
        'stroke-linecap' => 'round',
        'stroke-linejoin' => 'round',
        'aria-hidden' => 'true',
        'focusable' => 'false',
    ]) }}
>
    @switch($name)
        @case('add')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('add_photo_alternate')
            <rect x="3" y="5" width="15" height="14" rx="2" />
            <path d="m4 16 4-4 3 3 2.5-2.5L18 16" />
            <circle cx="8.5" cy="9.5" r="1.2" />
            <path d="M19 3v5M16.5 5.5h5" />
            @break
        @case('auto_awesome')
            <path d="m12 3 1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3Z" />
            <path d="m19 14 .9 2.1L22 17l-2.1.9L19 20l-.9-2.1L16 17l2.1-.9L19 14Z" />
            @break
        @case('chat')
            <path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-9.5A7.5 7.5 0 0 1 10.5 4H12a8 8 0 0 1 8 7.5Z" />
            <path d="M8 11h8M8 14h5" />
            @break
        @case('check_circle')
            <circle cx="12" cy="12" r="9" />
            <path d="m8 12 2.5 2.5L16 9" />
            @break
        @case('arrow_back')
            <path d="m15 18-6-6 6-6M9 12h12" />
            @break
        @case('chevron_right')
            <path d="m9 18 6-6-6-6" />
            @break
        @case('close')
            <path d="m18 6-12 12M6 6l12 12" />
            @break
        @case('dashboard')
            <rect x="3" y="3" width="8" height="8" rx="1.5" />
            <rect x="13" y="3" width="8" height="5" rx="1.5" />
            <rect x="13" y="10" width="8" height="11" rx="1.5" />
            <rect x="3" y="13" width="8" height="8" rx="1.5" />
            @break
        @case('delete')
            <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 10v6M14 10v6" />
            @break
        @case('eco')
            <path d="M20.5 3.5C12 3.5 5 5.5 5 13a7 7 0 0 0 7 7c7.5 0 8.5-8 8.5-16.5Z" />
            <path d="M3 21c3-5 7-8 13-11" />
            @break
        @case('edit')
            <path d="M12 20h9" />
            <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5Z" />
            @break
        @case('event_busy')
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 10h18M9.5 13.5l5 5M14.5 13.5l-5 5" />
            @break
        @case('error')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 8v5M12 16h.01" />
            @break
        @case('fact_check')
            <path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
            <path d="M14 3v5h5M8 13l1.5 1.5L12 12M13 14h3M8 18h8" />
            @break
        @case('forum')
            <path d="M4 5h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-6l-5 3v-3H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" />
            <path d="M7 10h10M7 13h7" />
            @break
        @case('grid_view')
            <rect x="3" y="3" width="8" height="8" rx="1.5" />
            <rect x="13" y="3" width="8" height="8" rx="1.5" />
            <rect x="3" y="13" width="8" height="8" rx="1.5" />
            <rect x="13" y="13" width="8" height="8" rx="1.5" />
            @break
        @case('info')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5M12 8h.01" />
            @break
        @case('inventory_2')
            <path d="m3 7 9-4 9 4v13H3V7Z" />
            <path d="M3 7h18M9 12h6" />
            @break
        @case('location_on')
            <path d="M12 21s-6-5.4-6-10a6 6 0 1 1 12 0c0 4.6-6 10-6 10Z" />
            <circle cx="12" cy="11" r="2.2" />
            @break
        @case('mail')
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="m4 7 8 6 8-6" />
            @break
        @case('logout')
            <path d="M10 17l5-5-5-5M15 12H3" />
            <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" />
            @break
        @case('manage_accounts')
            <circle cx="9" cy="8" r="3" />
            <path d="M3 20a6 6 0 0 1 12 0M18 8v6M15 11h6" />
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16" />
            @break
        @case('notifications')
        @case('notifications_none')
            <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" />
            @break
        @case('person')
            <circle cx="12" cy="8" r="4" />
            <path d="M4 21a8 8 0 0 1 16 0" />
            @break
        @case('search')
            <circle cx="10.8" cy="10.8" r="6.8" />
            <path d="m16 16 5 5" />
            @break
        @case('schedule')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3.5 2" />
            @break
        @case('print')
            <path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2" />
            <rect x="6" y="14" width="12" height="7" rx="1" />
            @break
        @case('receipt_long')
            <path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2V3Z" />
            <path d="M9 8h6M9 12h6" />
            @break
        @case('save')
            <path d="M5 3h12l4 4v14H3V3h2Z" />
            <path d="M7 3v6h10V3M7 21v-8h10v8" />
            @break
        @case('send')
            <path d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13" />
            @break
        @case('settings')
            <path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z" />
            <path d="m19.4 15 .1.1 1.2.9-1.2 2.1-1.4-.5a8 8 0 0 1-1.7 1l-.2 1.5h-2.4l-.3-1.5a8 8 0 0 1-1.8-1l-1.4.5-1.2-2.1 1.2-.9a7 7 0 0 1 0-2l-1.2-.9 1.2-2.1 1.4.5a8 8 0 0 1 1.8-1l.3-1.5h2.4l.2 1.5a8 8 0 0 1 1.7 1l1.4-.5 1.2 2.1-1.2.9a7 7 0 0 1-.1 2Z" transform="translate(-1 -1)" />
            @break
        @case('shopping_cart')
            <path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.5L22 8H6" />
            <circle cx="10" cy="20" r="1" />
            <circle cx="18" cy="20" r="1" />
            @break
        @case('shopping_basket')
            <path d="m3 10 2 10h14l2-10H3ZM8 10l4-7 4 7M8 14v3M12 14v3M16 14v3" />
            @break
        @case('storefront')
            <path d="M3 10v11h18V10M2 10l2-7h16l2 7M2 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0 2 2 0 0 0 2 0" />
            <path d="M9 21v-6h6v6" />
            @break
        @case('verified')
            <path d="m12 3 2.2 1.5 2.7-.1.8 2.6 2.2 1.6-.8 2.6.8 2.6-2.2 1.6-.8 2.6-2.7-.1L12 20l-2.2-1.5-2.7.1-.8-2.6-2.2-1.6.8-2.6-.8-2.6 2.2-1.6.8-2.6 2.7.1L12 3Z" />
            <path d="m9 12 2 2 4-4" />
            @break
        @case('visibility')
            <path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12Z" />
            <circle cx="12" cy="12" r="2.8" />
            @break
        @case('warning')
            <path d="m10.3 4.3-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-2.7l-8-14a2 2 0 0 0-3.4 0Z" />
            <path d="M12 9v4M12 17h.01" />
            @break
    @endswitch
</svg>

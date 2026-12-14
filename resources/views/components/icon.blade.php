@props(['name', 'size' => 20])
{{-- Inline SVG-iconen (lijnstijl, 1.75px). Decoratief tenzij er een aria-label wordt meegegeven. --}}
<svg {{ $attributes->merge(['class' => 'shrink-0', 'aria-hidden' => $attributes->has('aria-label') ? null : 'true']) }}
     width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
    @switch($name)
        @case('shield')
            <path d="M12 3 4.5 6v5.5c0 4.6 3.1 8.4 7.5 9.5 4.4-1.1 7.5-4.9 7.5-9.5V6L12 3Z"/>
            @break
        @case('shield-check')
            <path d="M12 3 4.5 6v5.5c0 4.6 3.1 8.4 7.5 9.5 4.4-1.1 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="m8.75 12 2.25 2.25 4.25-4.5"/>
            @break
        @case('home')
            <path d="M3.5 10.5 12 4l8.5 6.5"/><path d="M5.5 9v10.5h13V9"/><path d="M10 19.5v-5h4v5"/>
            @break
        @case('calendar')
            <rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 9.5h17M8 3v4M16 3v4"/>
            @break
        @case('users')
            <circle cx="9" cy="8.5" r="3.25"/><path d="M3.5 19.5c.6-3 2.8-4.75 5.5-4.75s4.9 1.75 5.5 4.75"/><path d="M15.5 5.6a3.25 3.25 0 0 1 0 5.8M17.5 14.9c1.6.6 2.7 2.2 3 4.6"/>
            @break
        @case('user')
            <circle cx="12" cy="8" r="3.75"/><path d="M4.5 20c.8-3.6 3.6-5.75 7.5-5.75s6.7 2.15 7.5 5.75"/>
            @break
        @case('upload')
            <path d="M12 15.5V4M7.5 8.5 12 4l4.5 4.5"/><path d="M4.5 14.5v3.5a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3.5"/>
            @break
        @case('download')
            <path d="M12 4v11.5M7.5 11 12 15.5l4.5-4.5"/><path d="M4.5 14.5v3.5a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3.5"/>
            @break
        @case('file')
            <path d="M14 3.5H7a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8.5l-5-5Z"/><path d="M14 3.5v5h5M9 13h6M9 16.5h4"/>
            @break
        @case('wallet')
            <path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11v3.5"/><rect x="4" y="7.5" width="16.5" height="12" rx="2.5"/><path d="M16.5 13.5h.01"/>
            @break
        @case('clock')
            <circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>
            @break
        @case('map-pin')
            <path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11Z"/><circle cx="12" cy="10" r="2.25"/>
            @break
        @case('building')
            <path d="M4.5 20.5v-14l7-3v17M11.5 7.5l8 2.5v10.5"/><path d="M3 20.5h18M7.5 9v.01M7.5 12.5v.01M7.5 16v.01M15 13v.01M15 16.5v.01"/>
            @break
        @case('inbox')
            <path d="M3.5 13.5 6 5.5h12l2.5 8v5a1.5 1.5 0 0 1-1.5 1.5H5a1.5 1.5 0 0 1-1.5-1.5v-5Z"/><path d="M3.5 13.5H8l1.5 2.5h5l1.5-2.5h4.5"/>
            @break
        @case('list')
            <path d="M9 6.5h11M9 12h11M9 17.5h11M4.5 6.5h.01M4.5 12h.01M4.5 17.5h.01"/>
            @break
        @case('logout')
            <path d="M14.5 4.5h3a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2h-3"/><path d="M10 16.5 5.5 12 10 7.5M5.5 12h10"/>
            @break
        @case('menu')
            <path d="M4 7h16M4 12h16M4 17h16"/>
            @break
        @case('x')
            <path d="M6 6l12 12M18 6 6 18"/>
            @break
        @case('chevron-left')
            <path d="m14.5 6-6 6 6 6"/>
            @break
        @case('chevron-right')
            <path d="m9.5 6 6 6-6 6"/>
            @break
        @case('chevron-down')
            <path d="m6 9.5 6 6 6-6"/>
            @break
        @case('arrow-right')
            <path d="M4.5 12h15M14 6.5l5.5 5.5-5.5 5.5"/>
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14"/>
            @break
        @case('check')
            <path d="m5 12.5 4.5 4.5L19 7.5"/>
            @break
        @case('alert')
            <path d="M12 4 2.75 19.5h18.5L12 4Z"/><path d="M12 10v4M12 17h.01"/>
            @break
        @case('info')
            <circle cx="12" cy="12" r="8.5"/><path d="M12 11v5M12 8h.01"/>
            @break
        @case('eye')
            <path d="M2.75 12S6 5.5 12 5.5 21.25 12 21.25 12 18 18.5 12 18.5 2.75 12 2.75 12Z"/><circle cx="12" cy="12" r="2.75"/>
            @break
        @case('phone')
            <path d="M5 4h3.5l1.5 4-2.25 1.5a11 11 0 0 0 6.75 6.75L16 14l4 1.5V19a1.5 1.5 0 0 1-1.6 1.5A15.5 15.5 0 0 1 3.5 5.6 1.5 1.5 0 0 1 5 4Z"/>
            @break
        @case('mail')
            <rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4 7 8 6 8-6"/>
            @break
        @case('heart')
            <path d="M12 19.5S3.5 14.6 3.5 8.9A4.4 4.4 0 0 1 12 7a4.4 4.4 0 0 1 8.5 1.9c0 5.7-8.5 10.6-8.5 10.6Z"/>
            @break
        @case('search')
            <circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.4-4.4"/>
            @break
        @case('lock')
            <rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>
            @break
        @case('radar')
            <circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><path d="M12 12 18 6"/>
            @break
        @case('siren')
            <path d="M6.5 18v-5.5a5.5 5.5 0 0 1 11 0V18"/><path d="M4.5 18h15v2.5h-15zM12 3v2M4.2 6.2l1.4 1.4M19.8 6.2l-1.4 1.4"/>
            @break
        @case('graduation')
            <path d="m2.5 9.5 9.5-5 9.5 5-9.5 5-9.5-5Z"/><path d="M6.5 11.6v4.4c1.5 1.6 3.3 2.5 5.5 2.5s4-.9 5.5-2.5v-4.4M21.5 9.5v5"/>
            @break
        @case('handshake')
            <path d="m11 7.5-2-2-6 6 2 2M13 7.5l2-2 6 6-2 2"/><path d="m5 13.5 4.5 4.5a1.4 1.4 0 0 0 2-2M8 12.5l4.5 4.5a1.4 1.4 0 0 0 2-2l-3-3M11.5 12l2.5 2.5a1.4 1.4 0 0 0 2-2L11 7.5l-2.5 2.5a1.4 1.4 0 0 0 2 2l1.5-1.5"/>
            @break
        @case('copy')
            <rect x="8.5" y="8.5" width="11" height="11" rx="2"/><path d="M15.5 8.5V6a1.5 1.5 0 0 0-1.5-1.5H6A1.5 1.5 0 0 0 4.5 6v8A1.5 1.5 0 0 0 6 15.5h2.5"/>
            @break
        @case('send')
            <path d="M20.5 3.5 10 14M20.5 3.5 14 20.5l-4-6.5-6.5-4 17-6.5Z"/>
            @break
        @case('pencil')
            <path d="M15.5 4.5 19.5 8.5 8.5 19.5H4.5v-4l11-11Z"/>
            @break
        @case('trash')
            <path d="M4.5 7h15M9.5 7V4.5h5V7M6.5 7l1 13h9l1-13"/>
            @break
        @case('moon')
            <path d="M19.5 14.5A7.5 7.5 0 0 1 9.5 4.5a7.5 7.5 0 1 0 10 10Z"/>
            @break
        @default
            <circle cx="12" cy="12" r="8.5"/>
    @endswitch
</svg>

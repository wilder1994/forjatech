@props(['name'])
@php
    $icons = [
        'home' => '<path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1z"/>',
        'orders' => '<rect x="6" y="3.5" width="12" height="17" rx="2"/><path d="M9 3.5V2.5M15 3.5V2.5M9 9h6M9 13h6M9 17h4"/>',
        'report' => '<path d="M7 3.5h7l4 4V20a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1z"/><path d="M14 3.5V8h4.5M8.5 13v5M12 11.5V18M15.5 15v3"/>',
        'clients' => '<circle cx="9" cy="8" r="2.6"/><path d="M3.8 19c.4-2.7 2.3-4 5.2-4s4.8 1.3 5.2 4"/><circle cx="17" cy="9" r="2"/><path d="M16 19c.2-1.8 1.2-3 3.2-3.4"/>',
        'finish' => '<path d="M14.2 3.8 20.2 9.8 11 19H5v-6z"/><path d="M12.5 5.5l6 6"/>',
        'wrench' => '<path d="M14.8 6.2a3.6 3.6 0 0 0-4.9 4.9L4.2 16.8 7.2 19.8l5.7-5.7a3.6 3.6 0 0 0 4.9-4.9L15.4 11.6 12.4 8.6z"/>',
        'repair' => '<path d="M14.5 4.5 19.5 9.5l-1.6.8-6.6 6.6-3.2-3.2 6.6-6.6z"/><path d="M4.5 19.5l3.2-1.2 1-3.2"/>',
        'users' => '<circle cx="12" cy="8" r="3"/><path d="M5.5 19.5c.7-3 2.8-4.5 6.5-4.5s5.8 1.5 6.5 4.5"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 3.5v2.2M12 18.3v2.2M3.5 12h2.2M18.3 12h2.2M5.8 5.8l1.6 1.6M16.6 16.6l1.6 1.6M18.2 5.8l-1.6 1.6M7.4 16.6l-1.6 1.6"/>',
        'bell' => '<path d="M6.2 9.2a5.8 5.8 0 0 1 11.6 0c0 6.2 2.4 6.2 2.4 8.3H3.8c0-2.1 2.4-2.1 2.4-8.3"/><path d="M10 20.2a2 2 0 0 0 4 0"/>',
        'logout' => '<path d="M9 6H5.5A1.5 1.5 0 0 0 4 7.5v9A1.5 1.5 0 0 0 5.5 18H9"/><path d="M10 12h10"/><path d="M16.5 8.5 20 12l-3.5 3.5"/>',
        'chevron' => '<path d="M14.5 6.5 9 12l5.5 5.5"/>',
    ];
@endphp
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'nav-ico']) }}>{!! $icons[$name] ?? '' !!}</svg>

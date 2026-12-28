<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.session-watch')
    <title>{{ $shop->trade_name ?? 'Armería' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Oswald:wght@500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans">
@if (session('wcodex_support') && session('wcodex_return_url'))
    <div class="flex items-center justify-between gap-3 bg-ink px-4 py-2 text-sm text-paper">
        <span>Sesión de soporte WCodex</span>
        <a href="{{ session('wcodex_return_url') }}" class="text-brass">Volver a WCodex</a>
    </div>
@endif
@php
    $user = auth()->user();
    $nav = [
        ['dashboard', 'home', 'Inicio', url('/')],
        ['orders', 'orders', 'Órdenes de servicio', url('/ordenes')],
        ['indumil', 'report', 'Reporte INDUMIL', url('/indumil')],
        ['clients', 'clients', 'Clientes', url('/clientes')],
    ];
@endphp
<div class="shell">
    <aside class="sidebar">
        <div class="brand-row">
            <div class="brand-mark">
                @if (!empty($shop?->logo_path))
                    <img src="{{ url('/marca/logo') }}?v={{ $shop->updated_at?->getTimestamp() }}" alt="" class="brand-logo">
                @else
                    <svg viewBox="0 0 48 48" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6">
                        <circle cx="24" cy="24" r="16"/><circle cx="24" cy="24" r="4"/><path d="M24 4v8M24 36v8M4 24h8M36 24h8"/>
                    </svg>
                @endif
            </div>
            <div class="side-copy min-w-0">
                <div class="truncate font-display text-base leading-none tracking-wide">{{ $shop->trade_name ?? 'ARMERÍA' }}</div>
                <div class="mt-1 text-[10px] uppercase tracking-[.16em] text-mute">Forjatech</div>
            </div>
        </div>
        <nav class="nav-scroll flex-1">
            @foreach ($nav as [$module, $icon, $label, $href])
                @php
                    $active = match ($module) {
                        'dashboard' => request()->is('/'),
                        'orders' => request()->is('ordenes', 'ordenes/*'),
                        'indumil' => request()->is('indumil', 'indumil/*'),
                        'clients' => request()->is('clientes', 'clientes/*'),
                        default => false,
                    };
                @endphp
                @if ($user->canViewModule($module))
                    <a href="{{ $href }}" class="nav-link {{ $active ? 'active' : '' }}" title="{{ $label }}">
                        <x-icon :name="$icon" />
                        <span class="nav-label">{{ $label }}</span>
                    </a>
                @endif
            @endforeach
            @if ($user->canViewModule('catalog_personalizacion') || $user->canViewModule('catalog_mantenimiento') || $user->canViewModule('catalog_reparacion'))
                <div class="nav-group">Catálogo</div>
                @foreach (['personalizacion' => ['finish', 'Personalización'], 'mantenimiento' => ['wrench', 'Mantenimiento'], 'reparacion' => ['repair', 'Reparación']] as $key => [$icon, $label])
                    @if ($user->canViewModule('catalog_'.$key))
                        <a href="{{ url('/catalogo/'.$key) }}" class="nav-link {{ request()->is('catalogo/'.$key) ? 'active' : '' }}" title="{{ $label }}">
                            <x-icon :name="$icon" />
                            <span class="nav-label">{{ $label }}</span>
                        </a>
                    @endif
                @endforeach
            @endif
            <div class="nav-group">Sistema</div>
            @if ($user->canViewModule('users'))
                <a href="{{ url('/usuarios') }}" class="nav-link {{ request()->is('usuarios') ? 'active' : '' }}" title="Usuarios">
                    <x-icon name="users" />
                    <span class="nav-label">Usuarios</span>
                </a>
            @endif
            @if ($user->canViewModule('settings'))
                <a href="{{ url('/configuracion') }}" class="nav-link {{ request()->is('configuracion') ? 'active' : '' }}" title="Configuración">
                    <x-icon name="settings" />
                    <span class="nav-label">Configuración</span>
                </a>
            @endif
            @if ($user->canViewModule('alerts'))
                <a href="{{ url('/notificaciones') }}" class="nav-link {{ request()->is('notificaciones') ? 'active' : '' }}" title="Notificaciones">
                    <x-icon name="bell" />
                    <span class="nav-label">Notificaciones</span>
                </a>
            @endif
        </nav>
        <div class="side-foot">
            <div class="side-copy px-2">
                <div class="truncate text-sm font-semibold">{{ $user->actorLabel() }}</div>
                <div class="text-[11px] text-mute">{{ $user->roleLabel() }}</div>
            </div>
            <form method="post" action="{{ url('/salir') }}" class="mt-1">
                @csrf
                <button class="nav-link w-full" title="Salir">
                    <x-icon name="logout" />
                    <span class="nav-label">Salir</span>
                </button>
            </form>
        </div>
    </aside>
    <button type="button" class="sidebar-toggle" data-sidebar-toggle aria-expanded="true" aria-label="Ocultar menú">
        <x-icon name="chevron" class="sidebar-chevron" />
    </button>
    <div class="min-w-0">
        <header class="topbar {{ $shop->header_path ? 'has-header' : '' }}">
            @if ($shop->header_path)
                <img class="topbar-bg" src="{{ url('/marca/header') }}?v={{ $shop->updated_at?->getTimestamp() }}" alt="">
            @endif
            <div class="topbar-bar">
            <div class="min-w-0">
                <div class="truncate font-display text-lg leading-none tracking-wide">{{ $shop->trade_name ?? 'ARMERÍA' }}</div>
                <div class="mt-0.5 truncate text-[10px] uppercase tracking-[.14em] text-mute">{{ $shop->tagline ?? '' }}</div>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <div class="text-right leading-tight">
                    <div>{{ now()->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}</div>
                    <div class="text-xs text-mute">{{ now()->format('h:i a') }}</div>
                </div>
                @if ($user->canViewModule('alerts'))
                    <a href="{{ url('/notificaciones') }}" class="btn-ghost">Avisos {{ $unreadAlerts ? '('.$unreadAlerts.')' : '' }}</a>
                @endif
            </div>
            </div>
        </header>
        <main class="page">
            @if (session('ok'))
                <div class="flash">{{ session('ok') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>

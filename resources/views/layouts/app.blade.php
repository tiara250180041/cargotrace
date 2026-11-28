<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - CargoTrace</title>

    {{-- Tailwind CSS (Play CDN), Leaflet and Chart.js: see docs/ATTRIBUTION.md --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { navy: { 900: '#0a1c36', 800: '#102a4c', 700: '#17375f' }, brand: { 500: '#1d7fb8', 600: '#16699b' } } } } };
    </script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style type="text/tailwindcss">
        @layer components {
            .card { @apply bg-white rounded-xl shadow-sm border border-slate-200/70 p-5; }
            .btn { @apply inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition; }
            .btn-primary { @apply btn bg-brand-500 text-white hover:bg-brand-600; }
            .btn-secondary { @apply btn bg-white border border-slate-300 text-slate-700 hover:bg-slate-50; }
            .btn-danger { @apply btn bg-red-600 text-white hover:bg-red-700; }
            .input { @apply block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500; }
            .label { @apply mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500; }
            .th { @apply px-3 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500; }
            .td { @apply px-3 py-3 text-sm text-slate-700; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800">
@php
    $user = auth()->user();
    $unread = $user->appNotifications()->whereNull('read_at')->count();
    $nav = [
        ['dashboard', 'Dashboard', 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10', 'dashboard'],
        ['shipments.index', 'Shipments', 'M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8', 'shipments*'],
        ['tracking.index', 'Tracking', 'M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11zM12 12a2 2 0 100-4 2 2 0 000 4z', 'tracking*'],
        ['exceptions.index', 'Exceptions', 'M12 9v4m0 4h.01M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z', 'exceptions*'],
        ['notifications.index', 'Notifications', 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0', 'notifications*'],
    ];
    if ($user->isStaff()) {
        $nav[] = ['reports.index', 'Reports', 'M3 17l6-6 4 4 8-8M14 7h7v7', 'reports*'];
    }
    if ($user->isAdmin()) {
        $nav[] = ['carriers.index', 'Carriers', 'M3 7h11v9H3zM14 10h4l3 3v3h-7M7 19a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4z', 'carriers*'];
        $nav[] = ['locations.index', 'Locations', 'M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11z', 'locations*'];
        $nav[] = ['users.index', 'Users', 'M17 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M10 10a4 4 0 100-8 4 4 0 000 8zM21 20v-2a4 4 0 00-3-3.9', 'users*'];
        $nav[] = ['audit.index', 'Audit Log', 'M9 12h6M9 16h6M9 8h6M5 3h14v18H5z', 'audit-logs*'];
    }
@endphp

<div class="flex min-h-screen">
    <aside class="hidden w-60 shrink-0 flex-col bg-gradient-to-b from-navy-900 to-navy-800 text-slate-200 md:flex">
        <div class="flex items-center gap-3 px-5 py-6">
            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-white/10 text-xl">📦</div>
            <span class="text-xl font-semibold text-white">CargoTrace</span>
        </div>
        <nav class="flex-1 space-y-1 px-3">
            @foreach ($nav as [$route, $label, $icon, $pattern])
                <a href="{{ route($route) }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ request()->is($pattern) ? 'bg-brand-500/30 text-white' : 'hover:bg-white/10' }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                    {{ $label }}
                    @if ($route === 'notifications.index' && $unread > 0)
                        <span class="ml-auto rounded-full bg-red-500 px-2 text-xs text-white">{{ $unread }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="px-3 pb-6">
            @csrf
            <button class="w-full rounded-lg px-3 py-2.5 text-left text-sm font-medium hover:bg-white/10">⎋ Log out</button>
        </form>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="flex items-center justify-between bg-gradient-to-r from-navy-900 to-navy-700 px-6 py-5 text-white">
            <div>
                <h1 class="text-2xl font-semibold">@yield('heading', 'Dashboard')</h1>
                <p class="text-xs text-slate-300">Group scenario: {{ config('cargotrace.group_name') }} · times in {{ config('app.timezone') }}</p>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('notifications.index') }}" class="relative rounded-full bg-white/10 px-3 py-1.5">🔔
                    @if ($unread > 0)<span class="absolute -right-1 -top-1 rounded-full bg-red-500 px-1.5 text-[10px]">{{ $unread }}</span>@endif
                </a>
                <div class="text-right">
                    <div class="font-medium">{{ $user->name }}</div>
                    <div class="text-xs text-slate-300">{{ $user->role->label() }}</div>
                </div>
            </div>
        </header>

        {{-- mobile navigation --}}
        <nav class="flex gap-2 overflow-x-auto bg-navy-800 px-3 py-2 text-xs text-white md:hidden">
            @foreach ($nav as [$route, $label])
                <a href="{{ route($route) }}" class="whitespace-nowrap rounded-full bg-white/10 px-3 py-1.5">{{ $label }}</a>
            @endforeach
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="whitespace-nowrap rounded-full bg-white/10 px-3 py-1.5">Log out</button></form>
        </nav>

        <main class="space-y-5 p-4 md:p-6">
            @if (session('status'))
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>

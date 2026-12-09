
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dasbor') - CargoTrace</title>

    {{-- Tailwind CSS (Play CDN), Leaflet and Chart.js: see docs/ATTRIBUTION.md --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif']
                    },
                    colors: {
                        navy: {
                            900: '#06142b',
                            800: '#0b2447',
                            700: '#12315c'
                        },
                        brand: {
                            400: '#38bdf8',
                            500: '#2563eb',
                            600: '#1d4ed8'
                        },
                        accent: {
                            500: '#06b6d4'
                        }
                    }
                }
            }
        };
    </script>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">

    <style type="text/tailwindcss">
        @layer components {
            .card {
                @apply bg-white rounded-2xl shadow-[0_4px_20px_-6px_rgba(15,36,71,0.12)] border border-slate-200/60 p-5;
            }

            .btn {
                @apply inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-medium transition;
            }

            .btn-primary {
                @apply btn bg-gradient-to-r from-brand-500 to-accent-500 text-white shadow-sm hover:brightness-110;
            }

            .btn-secondary {
                @apply btn bg-white border border-slate-300 text-slate-700 hover:bg-slate-50;
            }

            .btn-danger {
                @apply btn bg-red-600 text-white hover:bg-red-700;
            }

            .input {
                @apply block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500;
            }

            .label {
                @apply mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500;
            }

            .th {
                @apply px-3 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500;
            }

            .td {
                @apply px-3 py-3 text-sm text-slate-700;
            }
        }
    </style>
</head>

<body class="bg-gradient-to-br from-slate-100 via-sky-50 to-indigo-50 font-sans text-slate-800 antialiased">

@php
    $user = auth()->user();
    $unread = $user->appNotifications()->whereNull('read_at')->count();

    $nav = [
        ['dashboard', 'Dasbor', 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10', 'dashboard'],
        ['shipments.index', 'Pengiriman', 'M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8', 'shipments*'],
        ['tracking.index', 'Pelacakan', 'M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11zM12 12a2 2 0 100-4 2 2 0 000 4z', 'tracking*'],
        ['exceptions.index', 'Pengecualian', 'M12 9v4m0 4h.01M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z', 'exceptions*'],
        ['news.index', 'Berita', 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z', 'news*'],
        ['tools.index', 'Cuaca & Kurs', 'M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 6 6 0 10-11.8 1.2A4 4 0 003 15z', 'tools*'],
        ['notifications.index', 'Notifikasi', 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0', 'notifications*'],
        ['payments.create', 'Pembayaran', 'M3 7h18v10H3zM3 11h18M7 15h3', 'pembayaran*'],
        ['payments.index', 'Transaksi', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2M9 12h6M9 16h4', 'transaksi*'],
    ];

    if ($user->isStaff()) {
        $nav[] = ['reports.index', 'Laporan', 'M3 17l6-6 4 4 8-8M14 7h7v7', 'reports*'];
    }

    if ($user->isAdmin()) {
        $nav[] = ['carriers.index', 'Pengangkut', 'M3 7h11v9H3zM14 10h4l3 3v3h-7M7 19a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4z', 'carriers*'];
        $nav[] = ['locations.index', 'Lokasi', 'M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11z', 'locations*'];
        $nav[] = ['users.index', 'Pengguna', 'M17 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M10 10a4 4 0 100-8 4 4 0 000 8zM21 20v-2a4 4 0 00-3-3.9', 'users*'];
        $nav[] = ['audit.index', 'Log Audit', 'M9 12h6M9 16h6M9 8h6M5 3h14v18H5z', 'audit-logs*'];
    }
@endphp

<div class="flex min-h-screen">

    <aside class="hidden w-60 shrink-0 flex-col bg-gradient-to-b from-navy-900 via-navy-800 to-navy-700 text-slate-200 shadow-xl md:flex">

        <div class="flex items-center gap-3 px-5 py-6">
            @include('partials.logo', ['size' => 42])
            <div class="leading-tight">
                <span class="block text-xl font-bold tracking-tight text-white">CargoTrace</span>
                <span class="block text-[10px] uppercase tracking-widest text-sky-300/80">Visibilitas pengiriman</span>
            </div>
        </div>

        <nav class="flex-1 space-y-1 px-3">
            @foreach ($nav as [$route, $label, $icon, $pattern])
                <a href="{{ route($route) }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ request()->is($pattern) ? 'bg-gradient-to-r from-brand-500 to-accent-500 text-white shadow-md' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">

                    <svg class="h-5 w-5" fill="none" stroke="currentColor"
                         stroke-width="1.7" stroke-linecap="round"
                         stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="{{ $icon }}"/>
                    </svg>

                    {{ $label }}

                    @if ($route === 'notifications.index' && $unread > 0)
                        <span class="ml-auto rounded-full bg-red-500 px-2 text-xs text-white">
                            {{ $unread }}
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="px-3 pb-6">
            @csrf
            <button class="w-full rounded-lg px-3 py-2.5 text-left text-sm font-medium hover:bg-white/10">
                ⎋ Keluar
            </button>
        </form>
    </aside>

    <div class="min-w-0 flex-1">

        <header class="flex items-center justify-between bg-gradient-to-r from-navy-900 to-navy-700 px-6 py-5 text-white">

            <div>
                <h1 class="text-2xl font-semibold">@yield('heading', 'Dasbor')</h1>
                <p class="text-xs text-slate-300">
                    Skenario kelompok: {{ config('cargotrace.group_name') }}
                    · waktu dalam {{ config('app.timezone') }}
                </p>
            </div>

            <div class="flex items-center gap-3 text-sm md:gap-4">

                <form method="GET" action="{{ route('tracking.index') }}" class="hidden sm:block">
                    <div class="flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2">
                        <svg class="h-4 w-4 text-slate-300" fill="none"
                             stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7"/>
                            <path d="M21 21l-4.3-4.3"/>
                        </svg>

                        <input name="number"
                               placeholder="Cari no. pengiriman…"
                               class="w-44 bg-transparent text-sm text-white placeholder-slate-300 focus:outline-none"
                               aria-label="Cari nomor pengiriman">
                    </div>
                </form>

                <a href="{{ route('notifications.index') }}"
                   class="relative rounded-full bg-white/10 px-3 py-1.5"
                   title="Notifikasi">

                    🔔

                    @if ($unread > 0)
                        <span class="absolute -right-1 -top-1 rounded-full bg-red-500 px-1.5 text-[10px]">
                            {{ $unread }}
                        </span>
                    @endif
                </a>

                {{-- PROFILE DROPDOWN --}}
                <details class="relative">
                    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-xl px-2 py-1.5 transition hover:bg-white/10">

                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-500 text-xs font-semibold uppercase">
                            {{ collect(explode(' ', $user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}
                        </div>

                        <div class="hidden text-right leading-tight sm:block">
                            <div class="font-medium">{{ $user->name }}</div>
                            <div class="text-xs text-slate-300">{{ $user->role->label() }}</div>
                        </div>

                        <svg class="h-4 w-4 text-slate-300" fill="none"
                             stroke="currentColor" stroke-width="2"
                             viewBox="0 0 24 24">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </summary>

                    <div class="absolute right-0 z-50 mt-2 w-56 overflow-hidden rounded-xl border border-slate-200 bg-white py-2 text-slate-700 shadow-xl">

                        <div class="border-b border-slate-100 px-4 py-3">
                            <p class="font-semibold text-slate-900">
                                {{ $user->name }}
                            </p>
                            <p class="truncate text-xs text-slate-500">
                                {{ $user->email }}
                            </p>
                        </div>

                        <a href="{{ route('profile.edit') }}"
                           class="block px-4 py-3 text-sm transition hover:bg-slate-100">
                            <span class="mr-2">👤</span>
                            Profil Saya
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="w-full px-4 py-3 text-left text-sm text-red-600 transition hover:bg-red-50">
                                <span class="mr-2">↪</span>
                                Keluar
                            </button>
                        </form>

                    </div>
                </details>
                {{-- END PROFILE DROPDOWN --}}

            </div>
        </header>

        {{-- mobile navigation --}}
        <nav class="flex gap-2 overflow-x-auto bg-navy-800 px-3 py-2 text-xs text-white md:hidden">

            @foreach ($nav as [$route, $label])
                <a href="{{ route($route) }}"
                   class="whitespace-nowrap rounded-full bg-white/10 px-3 py-1.5">
                    {{ $label }}
                </a>
            @endforeach

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="whitespace-nowrap rounded-full bg-white/10 px-3 py-1.5">
                    Keluar
                </button>
            </form>
        </nav>

        <main class="space-y-5 p-4 md:p-6">

            @if (session('status'))
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')

        </main>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}"></script>

@stack('scripts')

</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - CargoTrace</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ @filemtime(public_path('css/auth.css')) }}">
</head>
<body class="relative min-h-screen overflow-x-hidden bg-[#06142b]">
@include('partials.auth-scene')
<main class="relative z-10 flex min-h-screen items-center justify-center p-4">
    <div class="au-tilt grid w-full max-w-5xl items-center gap-8 lg:grid-cols-2">
        <div class="hidden text-white lg:block au-rise" style="animation-delay:.15s">
            <div class="flex items-center gap-3">@include('partials.logo', ['size' => 56])<span class="au-shine text-3xl font-bold">CargoTrace</span></div>
            <h2 class="mt-6 text-4xl font-bold leading-tight">Lacak setiap pengiriman<br>lewat <span class="text-cyan-300">udara</span>, <span class="text-cyan-300">laut</span> &amp; <span class="text-cyan-300">darat</span>.</h2>
            <p class="mt-3 max-w-md text-sky-100">Visibilitas pengiriman global, posisi peta langsung, estimasi tiba (ETA), dan peringatan kendala dalam satu platform.</p>
            <div class="mt-5 flex gap-2 text-sm"><span class="rounded-full bg-white/15 px-3 py-1">✈️ Udara</span><span class="rounded-full bg-white/15 px-3 py-1">🚢 Laut</span><span class="rounded-full bg-white/15 px-3 py-1">🚚 Darat</span></div>
        </div>
        <div class="au-cardwrap au-rise" style="animation-delay:.35s">
            <div class="au-glow"></div>
            <div class="au-card w-full rounded-2xl p-8">
                @yield('card')
            </div>
        </div>
    </div>
</main>
<script src="{{ asset('js/auth.js') }}?v={{ @filemtime(public_path('js/auth.js')) }}" defer></script>
</body>
</html>

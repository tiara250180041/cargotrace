@extends('layouts.app')
@section('title', 'Berita')
@section('heading', 'Berita')

@section('content')
@php
    $chip = fn ($active) => 'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-medium transition '
        .($active ? 'border-transparent bg-gradient-to-r from-brand-500 to-accent-500 text-white shadow' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-400 hover:text-brand-500');
    $keep = array_filter(['region' => $region !== 'id' ? $region : null, 'range' => $range !== 'any' ? $range : null]);
@endphp

<div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-navy-800 via-navy-700 to-brand-500 p-6 text-white shadow-lg md:p-8">
    <div class="pointer-events-none absolute -right-10 -top-10 h-48 w-48 rounded-full bg-white/10"></div>
    <div class="relative flex flex-wrap items-start justify-between gap-4">
        <div class="max-w-xl">
            <h2 class="text-2xl font-bold md:text-3xl">Berita Dunia <span class="ml-1 rounded-full bg-red-500 px-2 py-0.5 align-middle text-[11px] font-bold tracking-wide">● LANGSUNG</span></h2>
            <p class="mt-1 text-sm text-sky-100">Berita nyata dari Google News, Bing News, Antara, CNN Indonesia, detikcom, BBC, Al Jazeera, The Guardian, gCaptain dan lainnya — lengkap dengan foto asli dari portal berita.</p>
        </div>
        <div class="flex gap-2 text-sm">
            <span class="rounded-xl bg-white/15 px-4 py-2 font-semibold">📷 Foto asli · diperbarui otomatis</span>
        </div>
    </div>
    <form method="GET" action="{{ route('news.index') }}" class="relative mt-5 grid gap-2 md:grid-cols-[1fr_auto_auto_auto]" role="search">
        <input type="hidden" name="category" value="{{ $category }}">
        <div class="relative">
            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" aria-hidden="true">🔎</span>
            <input type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Cari berita apa saja: politik, presiden, kapal, pesawat, ekonomi…" aria-label="Cari berita"
                   class="w-full rounded-xl border-0 py-3 pl-10 pr-3 text-sm text-slate-800 shadow focus:ring-2 focus:ring-cyan-300">
        </div>
        <select name="range" aria-label="Rentang tanggal" class="rounded-xl border-0 py-3 text-sm text-slate-800 shadow">@foreach (config('news.ranges') as $k => $l)<option value="{{ $k }}" @selected($range === $k)>{{ $l }}</option>@endforeach</select>
        <select name="region" aria-label="Edisi" class="rounded-xl border-0 py-3 text-sm text-slate-800 shadow">@foreach (config('news.regions') as $k => $r)<option value="{{ $k }}" @selected($region === $k)>{{ $r['label'] }}</option>@endforeach</select>
        <button class="rounded-xl bg-cyan-400 px-6 py-3 text-sm font-semibold text-navy-900 shadow hover:bg-cyan-300">Cari</button>
        <div class="flex flex-wrap items-center gap-2 text-xs text-sky-100 md:col-span-4">Berita lama: dari
            <input type="date" name="from" value="{{ $from }}" aria-label="Dari tanggal" class="rounded-lg border-0 py-1.5 text-xs text-slate-800">
            sampai <input type="date" name="to" value="{{ $to }}" aria-label="Sampai tanggal" class="rounded-lg border-0 py-1.5 text-xs text-slate-800">
            <span class="opacity-80">(dipakai saat mencari kata kunci)</span></div>
    </form>
</div>

<div class="flex flex-wrap gap-2" role="navigation" aria-label="Kategori berita">
    @foreach ($cats as $slug => $c)
        <a href="{{ route('news.index', ['category' => $slug] + $keep) }}" class="{{ $chip($q === '' && $category === $slug) }}"><span aria-hidden="true">{{ $c['icon'] }}</span> {{ $c['label'] }}</a>
    @endforeach
</div>

<div class="flex flex-wrap items-center justify-between gap-2 text-sm text-slate-600">
    <span>@if ($q !== '')<strong>{{ $total }}</strong> hasil untuk “{{ $q }}” <a href="{{ route('news.index', ['category' => $category] + $keep) }}" class="ml-1 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium hover:bg-slate-200">✕ Hapus</a>@else Berita utama · {{ $cats[$category]['label'] }}@endif</span>
    <span class="text-xs text-slate-400">Diperbarui otomatis tiap {{ config('news.cache_minutes') }} menit · Terakhir {{ $fetchedAt->translatedFormat('d M Y H:i') }} · <a class="text-brand-500 hover:underline" href="{{ request()->fullUrlWithQuery(['refresh' => 1, 'page' => null]) }}">↻ Segarkan</a></span>
</div>

@if ($offline)
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
        ⚠️ Sumber berita tidak bisa dijangkau (internet mati atau diblokir). Pastikan komputer terhubung ke internet, lalu klik Refresh. Tidak ada berita contoh yang ditampilkan.
    </div>
@endif

@if ($items->isEmpty())
    <div class="card py-14 text-center">
        <div class="text-5xl" aria-hidden="true">📰</div>
        <h3 class="mt-3 text-lg font-semibold">Tidak ada berita dengan foto ditemukan</h3>
        <p class="mt-1 text-sm text-slate-500">Coba kata kunci lain, rentang tanggal lebih lebar, atau edisi negara lain.</p>
    </div>
@else
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($items as $i => $n)
            @php
                $img = $n['image'];
                $local = false;
                $hero = $i === 0 && $items->currentPage() === 1;
                $age = $n['published'] ? $n['published']->diffForHumans() : null;
            @endphp
            <article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_4px_20px_-6px_rgba(15,36,71,0.12)] transition hover:-translate-y-1 hover:shadow-xl {{ $hero ? 'sm:col-span-2 lg:col-span-3 lg:flex-row' : '' }}">
                <a href="{{ $n['url'] }}" @unless($local) target="_blank" rel="noopener noreferrer" @endunless class="relative block aspect-video overflow-hidden bg-slate-100 {{ $hero ? 'lg:aspect-auto lg:w-3/5' : '' }}" tabindex="-1" aria-hidden="true">
                    <img src="{{ $img }}" alt="" loading="lazy" referrerpolicy="no-referrer"  onerror="this.closest('article').remove()" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                    <span class="absolute left-3 top-3 rounded-full bg-black/60 px-2.5 py-1 text-[11px] font-semibold text-white backdrop-blur">{{ $n['source'] }}</span>
                </a>
                <div class="flex flex-1 flex-col justify-center p-4 {{ $hero ? 'lg:p-6' : '' }}">
                    <div class="mb-1 text-xs text-slate-400">{{ $age ?? 'Baru saja' }}@if ($n['published']) · {{ $n['published']->translatedFormat('d M Y H:i') }} UTC @endif</div>
                    <h3 class="{{ $hero ? 'text-xl md:text-2xl' : 'line-clamp-3 text-base' }} font-semibold leading-snug text-slate-900"><a href="{{ $n['url'] }}" @unless($local) target="_blank" rel="noopener noreferrer" @endunless class="hover:text-brand-500">{{ $n['title'] }}</a></h3>
                    @if ($n['summary'])<p class="mt-2 {{ $hero ? '' : 'line-clamp-3' }} text-sm text-slate-600">{{ $n['summary'] }}</p>@endif
                    <a href="{{ $n['url'] }}" @unless($local) target="_blank" rel="noopener noreferrer" @endunless class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-brand-500 hover:underline">Baca di {{ $n['source'] }} <span aria-hidden="true">↗</span></a>
                </div>
            </article>
        @endforeach
    </div>
    <x-pagination-info :paginator="$items" />
@endif
<p class="text-center text-[11px] text-slate-400">Berita dan foto adalah milik penerbit masing-masing; setiap kartu menautkan ke artikel aslinya.</p>
<script>setTimeout(function () { if (!document.querySelector('input[name=q]:focus')) location.reload(); }, {{ max(5, (int) config('news.cache_minutes')) * 60000 }});</script>
@endsection

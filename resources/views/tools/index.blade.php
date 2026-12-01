<style>
.fxsel{position:relative}
.fxsel-btn{display:flex;width:100%;align-items:center;gap:.5rem;text-align:left;cursor:pointer;background:#fff}
.fxsel-btn span.t{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.fxsel-flag{width:22px;height:16px;object-fit:cover;border-radius:2px;box-shadow:0 0 0 1px rgba(0,0,0,.15);flex:none}
.fxsel-list{position:absolute;z-index:50;left:0;right:0;top:calc(100% + 4px);min-width:260px;background:#fff;border:1px solid #cbd5e1;border-radius:.75rem;box-shadow:0 12px 30px rgba(15,23,42,.18);overflow:hidden}
.fxsel-list[hidden]{display:none}
.fxsel-list input{width:100%;border:0;border-bottom:1px solid #e2e8f0;padding:.55rem .75rem;font-size:.85rem;outline:none}
.fxsel-list ul{max-height:260px;overflow-y:auto;margin:0;padding:0;list-style:none}
.fxsel-list li{display:flex;align-items:center;gap:.5rem;padding:.4rem .75rem;font-size:.85rem;cursor:pointer}
.fxsel-list li:hover,.fxsel-list li.on{background:#eff6ff}
</style>
@extends('layouts.app')
@section('title', 'Cuaca & Kurs')
@section('heading', 'Cuaca & Kurs Mata Uang')

@section('content')
<div class="card" id="wx-explorer" data-places="{{ route('weather.places') }}" data-forecast="{{ route('weather.forecast') }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold">🌍 Cuaca di mana saja di dunia</h2>
        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs text-emerald-700">Data asli · Open-Meteo</span>
    </div>
    <p class="mb-3 text-xs text-slate-500">Cari <strong>negara, kota, kecamatan, desa, atau alamat rumah</strong> — atau klik titik mana pun di peta. Anda mendapat kondisi saat ini, 24/48 jam ke depan, dan 7 hari ke depan.</p>
    <div class="grid gap-4 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <div class="relative">
                <div class="flex gap-2">
                    <div class="relative flex-1"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" aria-hidden="true">🔎</span>
                        <input id="wx-q" type="search" autocomplete="off" placeholder="mis. Jakarta, Cibiru Bandung, Jl. Sudirman 1…" aria-label="Cari tempat" class="input pl-9"></div>
                    <button type="button" id="wx-me" class="btn-secondary" title="Gunakan lokasi saya" aria-label="Gunakan lokasi saya">◎</button>
                </div>
                <div id="wx-suggest" hidden class="absolute z-[1200] mt-1 max-h-72 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl"></div>
            </div>
            <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
                @foreach ([['Jakarta', '-6.2088,106.8456'], ['Tokyo', '35.6762,139.6503'], ['London', '51.5072,-0.1276'], ['New York', '40.7128,-74.006'], ['Dubai', '25.2048,55.2708'], ['Sydney', '-33.8688,151.2093'], ['Rotterdam', '51.9244,4.4777'], ['Singapore', '1.3521,103.8198']] as [$n, $c])
                    <button type="button" data-quick="{{ $c }}" class="rounded-full border border-slate-200 bg-white px-2.5 py-1 text-slate-600 hover:border-brand-400 hover:text-brand-500">{{ $n }}</button>
                @endforeach
            </div>
            <div id="wx-map" class="map-box mt-3" style="height:18rem" aria-label="Klik peta untuk melihat cuaca di sana"></div>
            <p class="mt-1 text-[11px] text-slate-400">Tips: geser dan zoom peta, lalu klik titik yang tepat (bahkan rumah Anda).</p>
        </div>
        <div class="lg:col-span-3"><div id="wx-status" class="mb-2 text-xs text-slate-500" aria-live="polite"></div><div id="wx-out"><div class="rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500">Memuat…</div></div></div>
    </div>
</div>

<div class="card">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold">💱 Konverter mata uang — semua negara</h2>
        <span class="rounded-full bg-sky-50 px-3 py-1 text-xs text-sky-700">{{ count($currencies) }} mata uang</span>
    </div>
    <p class="mb-4 text-xs text-slate-500">Kurs langsung. Pilih dua mata uang lalu gunakan <strong>⇄</strong> untuk membalik arah (mis. Rupiah → Dolar, lalu Dolar → Rupiah).</p>
    <form id="fxForm" data-url="{{ route('currency.convert') }}" data-rates-url="{{ route('currency.rates') }}" class="grid items-end gap-3 sm:grid-cols-12">
        <div class="sm:col-span-3"><label class="label" for="fx-amount">Jumlah</label><input id="fx-amount" type="number" min="0" step="any" value="1000000" class="input"></div>
        <div class="sm:col-span-3"><label class="label" for="fx-from">Dari</label>
            <select id="fx-from" class="input" data-flag-select>@foreach ($currencies as $code => $name)<option value="{{ $code }}" data-flag="{{ \App\Services\CurrencyService::flagOf($code) }}" data-emoji="{{ \App\Services\CurrencyService::flagEmoji($code) }}" @selected($code === 'IDR')>{{ $code }} – {{ $name }}</option>@endforeach</select></div>
        <div class="flex sm:col-span-1 sm:justify-center"><button type="button" id="fx-swap" class="btn-secondary w-full sm:w-auto" title="Tukar mata uang" aria-label="Tukar mata uang">⇄</button></div>
        <div class="sm:col-span-3"><label class="label" for="fx-to">Ke</label>
            <select id="fx-to" class="input" data-flag-select>@foreach ($currencies as $code => $name)<option value="{{ $code }}" data-flag="{{ \App\Services\CurrencyService::flagOf($code) }}" data-emoji="{{ \App\Services\CurrencyService::flagEmoji($code) }}" @selected($code === 'USD')>{{ $code }} – {{ $name }}</option>@endforeach</select></div>
        <div class="sm:col-span-2"><button class="btn-primary w-full">Konversi</button></div>
    </form>
    <div id="fx-result" class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-600" aria-live="polite">Tekan <em>Konversi</em> untuk melihat kurs.</div>

    <details class="mt-4" id="fx-rates-box">
        <summary class="cursor-pointer text-sm font-medium text-brand-500">Tampilkan kurs untuk setiap negara</summary>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <input id="fx-rates-search" type="search" placeholder="Cari negara atau mata uang…" class="input max-w-xs">
            <span id="fx-rates-title" class="text-xs text-slate-500"></span>
        </div>
        <div class="mt-3 max-h-96 overflow-auto rounded-xl border border-slate-200">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="sticky top-0 bg-slate-50"><tr><th class="th">Negara</th><th class="th">Mata uang</th><th class="th text-right">Kurs</th></tr></thead>
                <tbody id="fx-rates-body" class="divide-y divide-slate-100"><tr><td class="td" colspan="3">Buka bagian ini untuk memuat kurs.</td></tr></tbody>
            </table>
        </div>
    </details>
    <p class="mt-3 text-[11px] text-slate-400">Kurs oleh <a class="underline" href="https://www.exchangerate-api.com" target="_blank" rel="noopener">ExchangeRate-API</a>. Hanya informasi, bukan saran keuangan.</p>
</div>

<div class="card">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold">🌦️ Ibu kota — {{ count($countries) }} negara</h2>
        <input id="country-search" type="search" placeholder="Cari negara…" class="input max-w-xs" aria-label="Cari negara">
    </div>
    <p class="mb-4 text-xs text-slate-500">Kondisi saat ini di ibu kota tiap negara (Open-Meteo). Klik kartu untuk prakiraan lengkapnya di atas. Hanya informasi – cuaca tidak dipakai untuk memprediksi keterlambatan.</p>
    <div id="weather-status" class="mb-3 text-xs text-slate-500" aria-live="polite"></div>
    <div id="country-grid" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" data-url="{{ route('weather.countries') }}">
        @foreach ($countries as $c)
            <div class="country-card rounded-xl border border-slate-200 bg-white p-3 transition hover:shadow-md" data-code="{{ $c['code'] }}" data-name="{{ strtolower($c['name']) }}" data-lat="{{ $c['lat'] }}" data-lng="{{ $c['lng'] }}" role="button" tabindex="0" style="cursor:pointer">
                <div class="flex items-center gap-2">
                    <span class="flag text-xl" data-flag="{{ $c['code'] }}"></span>
                    <div class="min-w-0"><div class="truncate font-medium">{{ $c['name'] }}</div><div class="text-[11px] text-slate-400">{{ $c['currency'] }}</div></div>
                </div>
                <div class="weather-box mt-2 text-sm text-slate-400">Menunggu…</div>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/weather.js') }}?v={{ @filemtime(public_path('js/weather.js')) }}"></script>
<script>
    CargoFx.bind();
    CargoCountries.bind();
    document.getElementById('country-grid').addEventListener('click', (e) => {
        const c = e.target.closest('.country-card'); if (c && window.CargoWxOpen) CargoWxOpen(+c.dataset.lat, +c.dataset.lng, c.querySelector('.truncate').textContent + ' (capital)');
    });
</script>
@endpush

@extends('layouts.app')
@section('title', 'Lokasi')
@section('heading', 'Lokasi')

@section('content')
<div class="card">
    <h2 class="font-semibold">Peta semua lokasi ({{ count($mapLocations) }})</h2>
    <p class="mb-3 text-xs text-slate-500">⚓ pelabuhan · ✈️ bandara · 🏭 gudang · 📍 kota. Cari tempat di peta untuk menuju ke sana.</p>
    <div id="locMap" class="map-box map-compact"></div>
</div>

<div class="card">
    <h2 class="mb-1 font-semibold">Tambah lokasi</h2>
    <p class="mb-3 text-xs text-slate-500">Ketik nama tempat lalu gunakan <em>Cari koordinat</em> (API geocoding) untuk mengisi lintang/bujur. Jika layanan sedang gangguan, Anda tetap bisa mengetiknya manual.</p>
    <form method="POST" action="{{ route('locations.store') }}" class="grid gap-3 sm:grid-cols-6" id="locationForm" data-geocode-url="{{ route('geocode') }}">
        @csrf
        <div class="sm:col-span-2"><label class="label">Nama *</label><input name="name" id="loc-name" class="input" required value="{{ old('name') }}"></div>
        <div><label class="label">Kota *</label><input name="city" id="loc-city" class="input" required value="{{ old('city') }}"></div>
        <div><label class="label">Negara *</label><input name="country" id="loc-country" class="input" required value="{{ old('country') }}"></div>
        <div><label class="label">Jenis *</label>
            <select name="type" class="input">@foreach (config('cargotrace.location_types') as $t)<option value="{{ $t }}">{{ \App\Support\Label::of($t) }}</option>@endforeach</select></div>
        <div class="flex items-end"><button type="button" id="geoBtn" class="btn-secondary w-full">Cari koordinat</button></div>
        <div class="sm:col-span-2"><label class="label">Lintang *</label><input name="latitude" id="loc-lat" class="input" required value="{{ old('latitude') }}"></div>
        <div class="sm:col-span-2"><label class="label">Bujur *</label><input name="longitude" id="loc-lng" class="input" required value="{{ old('longitude') }}"></div>
        <div class="flex items-end sm:col-span-2"><button class="btn-primary w-full">Simpan lokasi</button></div>
    </form>
    <p id="geoMsg" class="mt-2 text-sm text-slate-500"></p>
</div>
<div class="card">
    <table class="min-w-full divide-y divide-slate-100">
        <thead class="bg-slate-50"><tr><th class="th">Nama</th><th class="th">Kota</th><th class="th">Negara</th><th class="th">Jenis</th><th class="th">Lintang / Bujur</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($locations as $l)
                <tr>
                    <td class="td font-medium">{{ $l->name }}</td><td class="td">{{ $l->city }}</td><td class="td">{{ $l->country }}</td><td class="td">{{ \App\Support\Label::of($l->type) }}</td>
                    <td class="td">{{ number_format($l->latitude, 4) }}, {{ number_format($l->longitude, 4) }}</td>
                    <td class="td text-right"><form method="POST" action="{{ route('locations.destroy', $l) }}" onsubmit="return confirm('Hapus lokasi ini?')">@csrf @method('DELETE')<button class="text-xs text-red-600 underline">Hapus</button></form></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <x-pagination-info :paginator="$locations" />
</div>
@endsection

@push('scripts')
@php $locMapData = ['locations' => $mapLocations, 'searchUrl' => route('map.search')]; @endphp
<script id="loc-map-data" type="application/json">@json($locMapData)</script>
<script>CargoMap.locations('locMap', JSON.parse(document.getElementById('loc-map-data').textContent));</script>
<script>CargoGeocode.bind(document.getElementById('locationForm'));</script>
@endpush

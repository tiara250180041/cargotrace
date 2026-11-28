@extends('layouts.app')
@section('title', 'Locations')
@section('heading', 'Locations')

@section('content')
<div class="card">
    <h2 class="mb-1 font-semibold">Add location</h2>
    <p class="mb-3 text-xs text-slate-500">Type a place name and use <em>Find coordinates</em> (geocoding API) to fill latitude/longitude. If the service is down you can still type them manually.</p>
    <form method="POST" action="{{ route('locations.store') }}" class="grid gap-3 sm:grid-cols-6" id="locationForm" data-geocode-url="{{ route('geocode') }}">
        @csrf
        <div class="sm:col-span-2"><label class="label">Name *</label><input name="name" id="loc-name" class="input" required value="{{ old('name') }}"></div>
        <div><label class="label">City *</label><input name="city" id="loc-city" class="input" required value="{{ old('city') }}"></div>
        <div><label class="label">Country *</label><input name="country" id="loc-country" class="input" required value="{{ old('country') }}"></div>
        <div><label class="label">Type *</label>
            <select name="type" class="input">@foreach (config('cargotrace.location_types') as $t)<option>{{ $t }}</option>@endforeach</select></div>
        <div class="flex items-end"><button type="button" id="geoBtn" class="btn-secondary w-full">Find coordinates</button></div>
        <div class="sm:col-span-2"><label class="label">Latitude *</label><input name="latitude" id="loc-lat" class="input" required value="{{ old('latitude') }}"></div>
        <div class="sm:col-span-2"><label class="label">Longitude *</label><input name="longitude" id="loc-lng" class="input" required value="{{ old('longitude') }}"></div>
        <div class="flex items-end sm:col-span-2"><button class="btn-primary w-full">Save location</button></div>
    </form>
    <p id="geoMsg" class="mt-2 text-sm text-slate-500"></p>
</div>
<div class="card">
    <table class="min-w-full divide-y divide-slate-100">
        <thead class="bg-slate-50"><tr><th class="th">Name</th><th class="th">City</th><th class="th">Country</th><th class="th">Type</th><th class="th">Lat / Lng</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($locations as $l)
                <tr>
                    <td class="td font-medium">{{ $l->name }}</td><td class="td">{{ $l->city }}</td><td class="td">{{ $l->country }}</td><td class="td">{{ $l->type }}</td>
                    <td class="td">{{ number_format($l->latitude, 4) }}, {{ number_format($l->longitude, 4) }}</td>
                    <td class="td text-right"><form method="POST" action="{{ route('locations.destroy', $l) }}" onsubmit="return confirm('Delete this location?')">@csrf @method('DELETE')<button class="text-xs text-red-600 underline">Delete</button></form></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <x-pagination-info :paginator="$locations" />
</div>
@endsection

@push('scripts')
<script>CargoGeocode.bind(document.getElementById('locationForm'));</script>
@endpush

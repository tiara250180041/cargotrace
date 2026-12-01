@extends('layouts.app')
@section('title', $shipment->shipment_number)
@section('heading', $shipment->shipment_number)

@section('content')
@php $dt = fn ($d) => $d ? $d->format('Y-m-d H:i') : '—'; @endphp

<div class="flex flex-wrap items-center gap-3">
    <x-transport-badge :mode="$shipment->transport_mode" class="!px-3 !py-1" />
    <x-status-badge :status="$shipment->current_status" class="!text-xs !px-3 !py-1" />
    @if ($delay->isDelayed)<x-status-badge :status="$shipment->delay_severity ?? 'DELAYED'" class="!text-xs !px-3 !py-1" /> @endif
    <div class="ml-auto flex gap-2">
        <a href="{{ route('shipments.index') }}" class="btn-secondary">← Kembali</a>
        @can('update', $shipment)<a href="{{ route('shipments.edit', $shipment) }}" class="btn-primary">Ubah</a>@endcan
        @can('delete', $shipment)
            <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('Delete this shipment?')">
                @csrf @method('DELETE')<button class="btn-danger">Hapus</button>
            </form>
        @endcan
    </div>
</div>

<div class="grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <h2 class="mb-3 font-semibold">Detail pengiriman</h2>
        <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
            <div><dt class="label">Pelanggan</dt><dd>{{ $shipment->customer->name }} @if($shipment->customer->company)<span class="text-slate-400">({{ $shipment->customer->company }})</span>@endif</dd></div>
            <div><dt class="label">Pengangkut</dt><dd>{{ $shipment->carrier->name }} ({{ $shipment->carrier->code }})</dd></div>
            <div><dt class="label">Asal</dt><dd>{{ $shipment->origin->name }}, {{ $shipment->origin->country }}</dd></div>
            <div><dt class="label">Tujuan</dt><dd>{{ $shipment->destination->name }}, {{ $shipment->destination->country }}</dd></div>
            <div><dt class="label">Moda transportasi</dt><dd><x-transport-badge :mode="$shipment->transport_mode" /> <span class="text-slate-500">{{ $shipment->transport_mode->label() }}</span></dd></div>
            <div><dt class="label">Jenis kargo</dt><dd>{{ \App\Support\Label::of($shipment->cargo_type) }}</dd></div>
            <div><dt class="label">Berat / volume</dt><dd>{{ number_format($shipment->weight_kg, 2) }} kg @if($shipment->volume_cbm) / {{ number_format($shipment->volume_cbm, 2) }} m³ @endif</dd></div>
            <div><dt class="label">Perkiraan berangkat</dt><dd>{{ $dt($shipment->expected_departure_at) }}</dd></div>
            <div><dt class="label">Referensi</dt><dd>{{ $shipment->reference_number ?? '—' }}</dd></div>
        </dl>
        @if ($shipment->items->isNotEmpty())
            <h3 class="mb-1 mt-5 text-sm font-semibold">Barang</h3>
            <table class="min-w-full text-sm"><tbody class="divide-y divide-slate-100">
                @foreach ($shipment->items as $i)<tr><td class="py-1.5">{{ $i->description }}</td><td class="py-1.5 text-right text-slate-500">× {{ $i->quantity }}{{ $i->weight_kg ? ' · '.$i->weight_kg.' kg' : '' }}</td></tr>@endforeach
            </tbody></table>
        @endif
    </div>

    <div class="space-y-4">
        <div class="card">
            <h2 class="mb-2 font-semibold">ETA &amp; keterlambatan</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Perkiraan tiba</dt><dd>{{ $dt($shipment->expected_arrival_at) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Estimasi (ETA)</dt><dd>{{ $dt($shipment->estimated_arrival_at) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Tiba aktual</dt><dd>{{ $dt($shipment->actual_arrival_at) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Keterlambatan</dt>
                    <dd>@if($delay->isDelayed)<span class="font-semibold text-red-600">{{ App\Services\EtaService::formatDuration($delay->delayMinutes) }}</span>@else <span class="text-emerald-600">Tepat waktu</span>@endif</dd></div>
            </dl>
            <p class="mt-3 rounded-lg bg-slate-50 p-3 text-xs leading-relaxed text-slate-600"><strong>Alasan:</strong> {{ $delay->reason }}</p>
        </div>

        <div class="card">
            <h2 class="mb-2 font-semibold">Cuaca di posisi saat ini</h2>
            <div id="weather" class="text-sm text-slate-500" data-url="{{ route('shipments.weather', $shipment) }}">Memuat…</div>
            <p class="mt-2 text-[11px] text-slate-400">Hanya informasi — tidak dipakai untuk memprediksi keterlambatan. Data: Open-Meteo.</p>
        </div>
    </div>
</div>

<div class="grid gap-4 lg:grid-cols-5">
    <div class="card lg:col-span-3">
        <h2 class="mb-3 font-semibold">Peta rute</h2>
        <div id="shipMap" class="map-box map-compact"></div>
        <p class="mt-2 text-xs text-slate-400">🟢 asal · 🔴 tujuan · 🔵 titik pelacakan · 🟠 pengecualian · cincin besar = lokasi saat ini</p>
    </div>

    <div class="card lg:col-span-2">
        <h2 class="mb-3 font-semibold">Linimasa</h2>
        <ol class="relative ml-2 space-y-4 border-l-2 border-slate-200 pl-5">
            @foreach ($shipment->trackingEvents as $e)
                <li class="relative">
                    <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full ring-4 ring-white {{ $e->is_exception ? 'bg-orange-500' : 'bg-brand-500' }}"></span>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-status-badge :status="$e->status" />
                        @if ($e->is_exception)<span class="rounded bg-orange-100 px-1.5 text-[10px] font-semibold uppercase text-orange-700">Pengecualian</span>@endif
                        <time class="text-xs text-slate-500">{{ $e->occurred_at->format('Y-m-d H:i') }}</time>
                    </div>
                    <p class="mt-0.5 text-sm">{{ $e->description }}</p>
                    <p class="text-xs text-slate-400">
                        @if ($e->location){{ $e->location->name }}@elseif($e->latitude !== null){{ number_format($e->latitude, 3) }}, {{ number_format($e->longitude, 3) }}@endif
                        @if ($e->user) · {{ $e->user->name }}@endif
                    </p>
                </li>
            @endforeach
        </ol>
    </div>
</div>

@can('addTracking', $shipment)
<div class="grid gap-4 lg:grid-cols-2">
    <div class="card">
        <h2 class="mb-3 font-semibold">Tambah peristiwa pelacakan</h2>
        @if (count($nextStatuses) === 0)
            <p class="text-sm text-slate-500">Pengiriman ini berstatus {{ $shipment->current_status->label() }} (final). Peristiwa baru tidak bisa ditambahkan.</p>
        @else
        <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="space-y-3" id="trackingForm">
            @csrf
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="label">Status *</label>
                    <select name="status" class="input" required>
                        @foreach ($nextStatuses as $s)<option value="{{ $s->value }}" @selected(old('status') === $s->value)>{{ $s->label() }}{{ $s === $shipment->current_status ? ' (pembaruan posisi)' : '' }}</option>@endforeach
                    </select></div>
                <div><label class="label">Waktu (kosong = sekarang)</label><input type="datetime-local" name="occurred_at" class="input" value="{{ old('occurred_at') }}"></div>
                <div class="sm:col-span-2"><label class="label">Lokasi</label>
                    <select name="location_id" class="input"><option value="">— tidak ada —</option>
                        @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('location_id') == $l->id)>{{ $l->name }} ({{ $l->city }})</option>@endforeach
                    </select></div>
                <div><label class="label">Lintang (opsional)</label><input name="latitude" class="input" value="{{ old('latitude') }}" placeholder="otomatis dari lokasi"></div>
                <div><label class="label">Bujur (opsional)</label><input name="longitude" class="input" value="{{ old('longitude') }}"></div>
                <div class="sm:col-span-2"><label class="label">Deskripsi</label><input name="description" class="input" value="{{ old('description') }}" maxlength="1000"></div>
            </div>
            <button class="btn-primary">Tambah peristiwa</button>
        </form>
        @endif
    </div>

    <div class="card">
        <h2 class="mb-3 font-semibold">Laporkan pengecualian</h2>
        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="space-y-3">
            @csrf
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="label">Jenis *</label>
                    <select name="type" class="input" required>
                        @foreach (App\Enums\ExceptionType::cases() as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                    </select></div>
                <div><label class="label">Tingkat keparahan *</label>
                    <select name="severity" class="input" required>
                        @foreach (App\Enums\Severity::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
                    </select></div>
                <div class="sm:col-span-2"><label class="label">Deskripsi</label><textarea name="description" rows="2" class="input" maxlength="2000"></textarea></div>
            </div>
            <button class="btn-primary">Laporkan pengecualian</button>
        </form>
    </div>
</div>
@endcan

<div class="card">
    <h2 class="mb-3 font-semibold">Pengecualian</h2>
    @forelse ($shipment->exceptions as $ex)
        <div class="border-t border-slate-100 py-3 first:border-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-medium">{{ $ex->type->label() }}</span>
                <x-status-badge :status="$ex->severity" /> <x-status-badge :status="$ex->status" />
                <span class="text-xs text-slate-400">terdeteksi {{ $ex->detected_at->format('Y-m-d H:i') }}@if($ex->resolved_at) · selesai {{ $ex->resolved_at->format('Y-m-d H:i') }}@endif</span>
            </div>
            @if ($ex->description)<p class="mt-1 text-sm text-slate-600">{{ $ex->description }}</p>@endif
            @if ($ex->resolution_note)<p class="mt-1 text-sm text-emerald-700">Penyelesaian: {{ $ex->resolution_note }}</p>@endif
            @can('update', $ex)
                @if ($ex->isOpen())
                    <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="mt-2 flex flex-wrap items-end gap-2">
                        @csrf @method('PATCH')
                        <div><label class="label">Status</label>
                            <select name="status" class="input">
                                @foreach (array_merge([$ex->status], $ex->status->allowedNext()) as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
                            </select></div>
                        <div class="min-w-[200px] flex-1"><label class="label">Catatan penyelesaian</label><input name="resolution_note" class="input" maxlength="2000"></div>
                        <button class="btn-secondary">Perbarui</button>
                    </form>
                @endif
            @endcan
        </div>
    @empty
        <p class="text-sm text-slate-400">Tidak ada pengecualian untuk pengiriman ini.</p>
    @endforelse
</div>
@endsection

@push('scripts')
<script id="map-data" type="application/json">@json($map)</script>
<script>
    CargoMap.shipment('shipMap', JSON.parse(document.getElementById('map-data').textContent));
    CargoWeather.load(document.getElementById('weather'));
</script>
@endpush

@extends('layouts.app')
@php $editing = $shipment->exists; @endphp
@section('title', $editing ? 'Ubah pengiriman' : 'Pengiriman baru')
@section('heading', $editing ? 'Ubah '.$shipment->shipment_number : 'Pengiriman baru')

@section('content')
@php
    $dt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d\TH:i') : '';
    $items = old('items', $shipment->items->map(fn ($i) => ['description' => $i->description, 'quantity' => $i->quantity, 'weight_kg' => $i->weight_kg])->all());
@endphp
<form method="POST" action="{{ $editing ? route('shipments.update', $shipment) : route('shipments.store') }}" class="card space-y-5">
    @csrf
    @if ($editing) @method('PUT') @endif

    <fieldset>
        <legend class="label">Moda transportasi *</legend>
        @php $currentMode = old('transport_mode', $shipment->transport_mode?->value ?? 'SEA'); @endphp
        <div class="grid gap-3 sm:grid-cols-3">
            @foreach (\App\Enums\TransportMode::cases() as $m)
                <label class="cursor-pointer">
                    <input type="radio" name="transport_mode" value="{{ $m->value }}" class="peer sr-only" @checked($currentMode === $m->value) required>
                    <div class="flex items-center gap-3 rounded-xl border-2 border-slate-200 bg-white p-3 transition peer-checked:border-brand-500 peer-checked:bg-sky-50 peer-checked:shadow peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400">
                        <span class="text-3xl" aria-hidden="true">{{ $m->icon() }}</span>
                        <div><div class="font-medium">Angkutan {{ $m->shortLabel() }}</div><div class="text-xs text-slate-500">{{ explode('(', $m->label())[1] ? rtrim(explode('(', $m->label())[1], ')') : '' }}</div></div>
                    </div>
                </label>
            @endforeach
        </div>
    </fieldset>

    <div class="grid gap-4 md:grid-cols-3">
        <div><label class="label">Pelanggan *</label>
            <select name="customer_id" class="input" required><option value="">Pilih…</option>
                @foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', $shipment->customer_id) == $c->id)>{{ $c->name }}{{ $c->company ? ' — '.$c->company : '' }}</option>@endforeach
            </select></div>
        <div><label class="label">Pengangkut *</label>
            <select name="carrier_id" class="input" required><option value="">Pilih…</option>
                @foreach ($carriers as $c)<option value="{{ $c->id }}" @selected(old('carrier_id', $shipment->carrier_id) == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div><label class="label">Nomor referensi</label>
            <input name="reference_number" class="input" value="{{ old('reference_number', $shipment->reference_number) }}" placeholder="PO pelanggan / kode booking"></div>

        <div><label class="label">Asal *</label>
            <select name="origin_id" class="input" required><option value="">Pilih…</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('origin_id', $shipment->origin_id) == $l->id)>{{ $l->name }} ({{ $l->city }})</option>@endforeach
            </select></div>
        <div><label class="label">Tujuan *</label>
            <select name="destination_id" class="input" required><option value="">Pilih…</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('destination_id', $shipment->destination_id) == $l->id)>{{ $l->name }} ({{ $l->city }})</option>@endforeach
            </select></div>
        <div><label class="label">Jenis kargo *</label>
            <select name="cargo_type" class="input" required>
                @foreach ($cargoTypes as $t)<option value="{{ $t }}" @selected(old('cargo_type', $shipment->cargo_type) === $t)>{{ \App\Support\Label::of($t) }}</option>@endforeach
            </select></div>

        <div><label class="label">Berat (kg) *</label><input type="number" step="0.01" min="0.01" name="weight_kg" class="input" required value="{{ old('weight_kg', $shipment->weight_kg) }}"></div>
        <div><label class="label">Volume (m³)</label><input type="number" step="0.01" min="0" name="volume_cbm" class="input" value="{{ old('volume_cbm', $shipment->volume_cbm) }}"></div>
        <div></div>

        <div><label class="label">Perkiraan berangkat *</label><input type="datetime-local" name="expected_departure_at" class="input" required value="{{ old('expected_departure_at', $dt($shipment->expected_departure_at)) }}"></div>
        <div><label class="label">Perkiraan tiba *</label><input type="datetime-local" name="expected_arrival_at" class="input" required value="{{ old('expected_arrival_at', $dt($shipment->expected_arrival_at)) }}"></div>
        <div><label class="label">Estimasi tiba (ETA saat ini)</label><input type="datetime-local" name="estimated_arrival_at" class="input" value="{{ old('estimated_arrival_at', $dt($shipment->estimated_arrival_at)) }}">
            <p class="mt-1 text-xs text-slate-400">Jika ETA lebih lambat dari perkiraan tiba, pengiriman ditandai terlambat.</p></div>
    </div>

    <div>
        <div class="mb-2 flex items-center justify-between"><h3 class="font-semibold">Barang kargo</h3>
            <button type="button" id="addItem" class="btn-secondary">+ Tambah barang</button></div>
        <div id="items" class="space-y-2"></div>
    </div>

    <div class="flex gap-2">
        <button class="btn-primary">{{ $editing ? 'Save changes' : 'Create shipment' }}</button>
        <a href="{{ $editing ? route('shipments.show', $shipment) : route('shipments.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
@endsection

@push('scripts')
<script id="items-data" type="application/json">@json(array_values($items))</script>
<script>
    const box = document.getElementById('items');
    let index = 0;
    function addItem(item = {}) {
        const i = index++;
        const row = document.createElement('div');
        row.className = 'grid gap-2 sm:grid-cols-12';
        row.innerHTML = `
            <input class="input sm:col-span-6" name="items[${i}][description]" placeholder="Deskripsi" required>
            <input class="input sm:col-span-2" type="number" min="1" name="items[${i}][quantity]" placeholder="Qty" required>
            <input class="input sm:col-span-3" type="number" step="0.01" min="0" name="items[${i}][weight_kg]" placeholder="Weight (kg)">
            <button type="button" class="btn-secondary sm:col-span-1" title="Remove">✕</button>`;
        row.querySelector('[name$="[description]"]').value = item.description ?? '';
        row.querySelector('[name$="[quantity]"]').value = item.quantity ?? 1;
        row.querySelector('[name$="[weight_kg]"]').value = item.weight_kg ?? '';
        row.querySelector('button').addEventListener('click', () => row.remove());
        box.appendChild(row);
    }
    document.getElementById('addItem').addEventListener('click', () => addItem());
    const existing = JSON.parse(document.getElementById('items-data').textContent);
    (existing.length ? existing : [{}]).forEach(addItem);
</script>
@endpush

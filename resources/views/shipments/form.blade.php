@extends('layouts.app')
@php $editing = $shipment->exists; @endphp
@section('title', $editing ? 'Edit shipment' : 'New shipment')
@section('heading', $editing ? 'Edit '.$shipment->shipment_number : 'New shipment')

@section('content')
@php
    $dt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d\TH:i') : '';
    $items = old('items', $shipment->items->map(fn ($i) => ['description' => $i->description, 'quantity' => $i->quantity, 'weight_kg' => $i->weight_kg])->all());
@endphp
<form method="POST" action="{{ $editing ? route('shipments.update', $shipment) : route('shipments.store') }}" class="card space-y-5">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="grid gap-4 md:grid-cols-3">
        <div><label class="label">Customer *</label>
            <select name="customer_id" class="input" required><option value="">Select…</option>
                @foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', $shipment->customer_id) == $c->id)>{{ $c->name }}{{ $c->company ? ' — '.$c->company : '' }}</option>@endforeach
            </select></div>
        <div><label class="label">Carrier *</label>
            <select name="carrier_id" class="input" required><option value="">Select…</option>
                @foreach ($carriers as $c)<option value="{{ $c->id }}" @selected(old('carrier_id', $shipment->carrier_id) == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div><label class="label">Reference number</label>
            <input name="reference_number" class="input" value="{{ old('reference_number', $shipment->reference_number) }}" placeholder="Customer PO / booking ref"></div>

        <div><label class="label">Origin *</label>
            <select name="origin_id" class="input" required><option value="">Select…</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('origin_id', $shipment->origin_id) == $l->id)>{{ $l->name }} ({{ $l->city }})</option>@endforeach
            </select></div>
        <div><label class="label">Destination *</label>
            <select name="destination_id" class="input" required><option value="">Select…</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('destination_id', $shipment->destination_id) == $l->id)>{{ $l->name }} ({{ $l->city }})</option>@endforeach
            </select></div>
        <div><label class="label">Cargo type *</label>
            <select name="cargo_type" class="input" required>
                @foreach ($cargoTypes as $t)<option value="{{ $t }}" @selected(old('cargo_type', $shipment->cargo_type) === $t)>{{ ucfirst(strtolower($t)) }}</option>@endforeach
            </select></div>

        <div><label class="label">Weight (kg) *</label><input type="number" step="0.01" min="0.01" name="weight_kg" class="input" required value="{{ old('weight_kg', $shipment->weight_kg) }}"></div>
        <div><label class="label">Volume (m³)</label><input type="number" step="0.01" min="0" name="volume_cbm" class="input" value="{{ old('volume_cbm', $shipment->volume_cbm) }}"></div>
        <div></div>

        <div><label class="label">Expected departure *</label><input type="datetime-local" name="expected_departure_at" class="input" required value="{{ old('expected_departure_at', $dt($shipment->expected_departure_at)) }}"></div>
        <div><label class="label">Expected arrival *</label><input type="datetime-local" name="expected_arrival_at" class="input" required value="{{ old('expected_arrival_at', $dt($shipment->expected_arrival_at)) }}"></div>
        <div><label class="label">Estimated arrival (current ETA)</label><input type="datetime-local" name="estimated_arrival_at" class="input" value="{{ old('estimated_arrival_at', $dt($shipment->estimated_arrival_at)) }}">
            <p class="mt-1 text-xs text-slate-400">If ETA is later than expected arrival the shipment becomes delayed.</p></div>
    </div>

    <div>
        <div class="mb-2 flex items-center justify-between"><h3 class="font-semibold">Cargo items</h3>
            <button type="button" id="addItem" class="btn-secondary">+ Add item</button></div>
        <div id="items" class="space-y-2"></div>
    </div>

    <div class="flex gap-2">
        <button class="btn-primary">{{ $editing ? 'Save changes' : 'Create shipment' }}</button>
        <a href="{{ $editing ? route('shipments.show', $shipment) : route('shipments.index') }}" class="btn-secondary">Cancel</a>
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
            <input class="input sm:col-span-6" name="items[${i}][description]" placeholder="Description" required>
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

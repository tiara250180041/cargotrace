@extends('layouts.app')
@section('title', 'Pengiriman')
@section('heading', 'Pengiriman')

@section('content')
@php
    $sortLink = function (string $column) use ($filters) {
        $dir = (($filters['sort'] ?? 'created_at') === $column && ($filters['dir'] ?? 'desc') === 'asc') ? 'desc' : 'asc';
        return request()->fullUrlWithQuery(['sort' => $column, 'dir' => $dir, 'page' => 1]);
    };
    $arrow = fn (string $c) => ($filters['sort'] ?? 'created_at') === $c ? (($filters['dir'] ?? 'desc') === 'asc' ? ' ▲' : ' ▼') : '';
@endphp

<div class="card">
    <form method="GET" action="{{ route('shipments.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="lg:col-span-2"><label class="label">Cari nomor pengiriman / referensi</label>
            <input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="mis. CT-000012"></div>
        <div><label class="label">Status</label>
            <select class="input" name="status"><option value="">Semua</option>
                @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>@endforeach
            </select></div>
        <div><label class="label">Moda transportasi</label>
            <select class="input" name="transport_mode"><option value="">Semua</option>
                @foreach (\App\Enums\TransportMode::cases() as $m)<option value="{{ $m->value }}" @selected(($filters['transport_mode'] ?? '') === $m->value)>{{ $m->icon() }} {{ $m->label() }}</option>@endforeach
            </select></div>
        <div><label class="label">Keterlambatan</label>
            <select class="input" name="delayed"><option value="">Semua</option>
                <option value="yes" @selected(($filters['delayed'] ?? '') === 'yes')>Terlambat</option>
                <option value="no" @selected(($filters['delayed'] ?? '') === 'no')>Tepat waktu</option></select></div>
        <div><label class="label">Pengangkut</label>
            <select class="input" name="carrier_id"><option value="">Semua</option>
                @foreach ($carriers as $c)<option value="{{ $c->id }}" @selected(($filters['carrier_id'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div><label class="label">Asal</label>
            <select class="input" name="origin_id"><option value="">Semua</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($filters['origin_id'] ?? '') == $l->id)>{{ $l->name }}</option>@endforeach
            </select></div>
        <div><label class="label">Tujuan</label>
            <select class="input" name="destination_id"><option value="">Semua</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($filters['destination_id'] ?? '') == $l->id)>{{ $l->name }}</option>@endforeach
            </select></div>
        <div class="grid grid-cols-2 gap-2">
            <div><label class="label">Keberangkatan dari</label><input type="date" class="input" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></div>
            <div><label class="label">sampai</label><input type="date" class="input" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></div>
        </div>
        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4">
            <button class="btn-primary">Terapkan filter</button>
            <a href="{{ route('shipments.index') }}" class="btn-secondary">Atur ulang</a>
            @can('create', App\Models\Shipment::class)
                <a href="{{ route('shipments.create') }}" class="btn-primary ml-auto">+ Pengiriman baru</a>
            @endcan
        </div>
    </form>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50"><tr>
                <th class="th"><a href="{{ $sortLink('shipment_number') }}">No. Pengiriman{{ $arrow('shipment_number') }}</a></th>
                <th class="th">Moda</th>
                <th class="th">Pelanggan</th><th class="th">Pengangkut</th><th class="th">Rute</th>
                <th class="th"><a href="{{ $sortLink('expected_arrival_at') }}">Perkiraan tiba{{ $arrow('expected_arrival_at') }}</a></th>
                <th class="th"><a href="{{ $sortLink('current_status') }}">Status{{ $arrow('current_status') }}</a></th>
                <th class="th"><a href="{{ $sortLink('delay_minutes') }}">Keterlambatan{{ $arrow('delay_minutes') }}</a></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($shipments as $s)
                    <tr class="hover:bg-slate-50">
                        <td class="td"><a class="font-medium text-brand-600 hover:underline" href="{{ route('shipments.show', $s) }}">{{ $s->shipment_number }}</a></td>
                        <td class="td"><x-transport-badge :mode="$s->transport_mode" /></td>
                        <td class="td">{{ $s->customer->name }}</td>
                        <td class="td">{{ $s->carrier->name }}</td>
                        <td class="td">{{ $s->origin->name }} → {{ $s->destination->name }}</td>
                        <td class="td whitespace-nowrap">{{ $s->expected_arrival_at->format('Y-m-d H:i') }}</td>
                        <td class="td"><x-status-badge :status="$s->current_status" /></td>
                        <td class="td whitespace-nowrap">
                            @if ($s->is_delayed)<x-status-badge :status="$s->delay_severity" /> {{ App\Services\EtaService::formatDuration($s->delay_minutes) }}
                            @else <span class="text-slate-400">tepat waktu</span> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="td py-10 text-center text-slate-400">Tidak ada pengiriman yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-info :paginator="$shipments" />
</div>
@endsection

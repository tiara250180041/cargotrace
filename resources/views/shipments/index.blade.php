@extends('layouts.app')
@section('title', 'Shipments')
@section('heading', 'Shipments')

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
        <div class="lg:col-span-2"><label class="label">Search shipment / reference number</label>
            <input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="e.g. SHP-2026-000012"></div>
        <div><label class="label">Status</label>
            <select class="input" name="status"><option value="">All</option>
                @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>@endforeach
            </select></div>
        <div><label class="label">Delay</label>
            <select class="input" name="delayed"><option value="">All</option>
                <option value="yes" @selected(($filters['delayed'] ?? '') === 'yes')>Delayed</option>
                <option value="no" @selected(($filters['delayed'] ?? '') === 'no')>On time</option></select></div>
        <div><label class="label">Carrier</label>
            <select class="input" name="carrier_id"><option value="">All</option>
                @foreach ($carriers as $c)<option value="{{ $c->id }}" @selected(($filters['carrier_id'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div><label class="label">Origin</label>
            <select class="input" name="origin_id"><option value="">All</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($filters['origin_id'] ?? '') == $l->id)>{{ $l->name }}</option>@endforeach
            </select></div>
        <div><label class="label">Destination</label>
            <select class="input" name="destination_id"><option value="">All</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($filters['destination_id'] ?? '') == $l->id)>{{ $l->name }}</option>@endforeach
            </select></div>
        <div class="grid grid-cols-2 gap-2">
            <div><label class="label">Departure from</label><input type="date" class="input" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></div>
            <div><label class="label">to</label><input type="date" class="input" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></div>
        </div>
        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4">
            <button class="btn-primary">Apply filters</button>
            <a href="{{ route('shipments.index') }}" class="btn-secondary">Reset</a>
            @can('create', App\Models\Shipment::class)
                <a href="{{ route('shipments.create') }}" class="btn-primary ml-auto">+ New shipment</a>
            @endcan
        </div>
    </form>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50"><tr>
                <th class="th"><a href="{{ $sortLink('shipment_number') }}">Shipment No.{{ $arrow('shipment_number') }}</a></th>
                <th class="th">Customer</th><th class="th">Carrier</th><th class="th">Route</th>
                <th class="th"><a href="{{ $sortLink('expected_arrival_at') }}">Expected arrival{{ $arrow('expected_arrival_at') }}</a></th>
                <th class="th"><a href="{{ $sortLink('current_status') }}">Status{{ $arrow('current_status') }}</a></th>
                <th class="th"><a href="{{ $sortLink('delay_minutes') }}">Delay{{ $arrow('delay_minutes') }}</a></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($shipments as $s)
                    <tr class="hover:bg-slate-50">
                        <td class="td"><a class="font-medium text-brand-600 hover:underline" href="{{ route('shipments.show', $s) }}">{{ $s->shipment_number }}</a></td>
                        <td class="td">{{ $s->customer->name }}</td>
                        <td class="td">{{ $s->carrier->name }}</td>
                        <td class="td">{{ $s->origin->name }} → {{ $s->destination->name }}</td>
                        <td class="td whitespace-nowrap">{{ $s->expected_arrival_at->format('Y-m-d H:i') }}</td>
                        <td class="td"><x-status-badge :status="$s->current_status" /></td>
                        <td class="td whitespace-nowrap">
                            @if ($s->is_delayed)<x-status-badge :status="$s->delay_severity" /> {{ App\Services\EtaService::formatDuration($s->delay_minutes) }}
                            @else <span class="text-slate-400">on time</span> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="td py-10 text-center text-slate-400">No shipments match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-info :paginator="$shipments" />
</div>
@endsection

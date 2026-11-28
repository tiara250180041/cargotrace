@extends('layouts.app')
@section('title', 'Reports')
@section('heading', 'Reports')

@section('content')
@php $t = $summary['totals']; $r = $summary['rates']; @endphp
<p class="-mt-2 text-sm text-slate-500">Summary and shipment activity report (generated live from the database).</p>

<div class="grid gap-4 sm:grid-cols-3">
    <div class="card"><div class="text-sm text-slate-500">Total shipments</div><div class="text-3xl font-semibold text-brand-600">{{ $t['total'] }}</div></div>
    <div class="card"><div class="text-sm text-slate-500">Delivered</div><div class="text-3xl font-semibold text-emerald-600">{{ $t['delivered'] }}</div></div>
    <div class="card"><div class="text-sm text-slate-500">In progress (not delivered / cancelled)</div>
        <div class="text-3xl font-semibold text-orange-500">{{ $t['total'] - $t['delivered'] - $summary['by_status']['CANCELLED'] }}</div></div>
</div>

<div class="card">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <div><label class="label">Departure from</label><input type="date" name="date_from" value="{{ $from }}" class="input"></div>
        <div><label class="label">to</label><input type="date" name="date_to" value="{{ $to }}" class="input"></div>
        <button class="btn-primary">Filter</button>
        <a class="btn-secondary" href="{{ route('reports.export', request()->query()) }}">⬇ Export CSV</a>
    </form>
</div>

<div class="card">
    <h2 class="mb-3 font-semibold">Shipment report</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50"><tr><th class="th">No</th><th class="th">Shipment No.</th><th class="th">Customer</th><th class="th">Origin</th><th class="th">Destination</th><th class="th">Status</th><th class="th">Delay</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($shipments as $s)
                    <tr>
                        <td class="td">{{ $shipments->firstItem() + $loop->index }}</td>
                        <td class="td"><a class="text-brand-600 hover:underline" href="{{ route('shipments.show', $s) }}">{{ $s->shipment_number }}</a></td>
                        <td class="td">{{ $s->customer->name }}</td><td class="td">{{ $s->origin->name }}</td><td class="td">{{ $s->destination->name }}</td>
                        <td class="td"><x-status-badge :status="$s->current_status" /></td>
                        <td class="td">{{ $s->is_delayed ? App\Services\EtaService::formatDuration($s->delay_minutes) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="td py-8 text-center text-slate-400">No shipments for this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-info :paginator="$shipments" />
</div>
@endsection

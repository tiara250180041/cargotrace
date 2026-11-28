@extends('layouts.app')
@section('title', 'Tracking')
@section('heading', 'Tracking')

@section('content')
<div class="card">
    <form method="GET" action="{{ route('tracking.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
        <div class="flex-1"><label class="label">Track a shipment by number</label>
            <input name="number" class="input" placeholder="SHP-2026-000001" required></div>
        <button class="btn-primary">Track</button>
    </form>
</div>

<div class="card">
    <h2 class="mb-3 font-semibold">Latest tracking events</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50"><tr><th class="th">Time</th><th class="th">Shipment</th><th class="th">Status</th><th class="th">Location</th><th class="th">Description</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($events as $e)
                    <tr class="{{ $e->is_exception ? 'bg-orange-50/60' : '' }}">
                        <td class="td whitespace-nowrap">{{ $e->occurred_at->format('Y-m-d H:i') }}</td>
                        <td class="td"><a class="text-brand-600 hover:underline" href="{{ route('shipments.show', $e->shipment_id) }}">{{ $e->shipment->shipment_number }}</a></td>
                        <td class="td"><x-status-badge :status="$e->status" /> @if($e->is_exception)<span class="text-xs font-semibold text-orange-600">EXCEPTION</span>@endif</td>
                        <td class="td">{{ $e->location?->name ?? ($e->latitude !== null ? number_format($e->latitude, 2).', '.number_format($e->longitude, 2) : '—') }}</td>
                        <td class="td">{{ $e->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="td py-8 text-center text-slate-400">No events yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-info :paginator="$events" />
</div>
@endsection

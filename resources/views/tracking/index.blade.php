@extends('layouts.app')
@section('title', 'Tracking')
@section('heading', 'Tracking')

@section('content')
<div class="card">
    <form method="GET" action="{{ route('tracking.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
        <div class="flex-1"><label class="label">Lacak pengiriman berdasarkan nomor</label>
            <input name="number" class="input" placeholder="CT-000001" required></div>
        <button class="btn-primary">Lacak</button>
    </form>
</div>

<div class="grid gap-4 sm:grid-cols-3">
    @foreach (\App\Enums\TransportMode::cases() as $m)
        <div class="card flex items-center gap-4">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl text-3xl {{ $m->pillClasses() }}" aria-hidden="true">{{ $m->icon() }}</div>
            <div><div class="text-xs text-slate-500">{{ $m->label() }}</div>
                <div class="text-2xl font-semibold">{{ (int) ($activeByMode[$m->value] ?? 0) }} <span class="text-sm font-normal text-slate-400">aktif</span></div></div>
        </div>
    @endforeach
</div>

<div class="card">
    <h2 class="mb-3 font-semibold">Peristiwa pelacakan terbaru</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50"><tr><th class="th">Waktu</th><th class="th">Pengiriman</th><th class="th">Status</th><th class="th">Lokasi</th><th class="th">Deskripsi</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($events as $e)
                    <tr class="{{ $e->is_exception ? 'bg-orange-50/60' : '' }}">
                        <td class="td whitespace-nowrap">{{ $e->occurred_at->format('Y-m-d H:i') }}</td>
                        <td class="td whitespace-nowrap"><x-transport-badge :mode="$e->shipment->transport_mode" :label="false" /> <a class="text-brand-600 hover:underline" href="{{ route('shipments.show', $e->shipment_id) }}">{{ $e->shipment->shipment_number }}</a></td>
                        <td class="td"><x-status-badge :status="$e->status" /> @if($e->is_exception)<span class="text-xs font-semibold text-orange-600">PENGECUALIAN</span>@endif</td>
                        <td class="td">{{ $e->location?->name ?? ($e->latitude !== null ? number_format($e->latitude, 2).', '.number_format($e->longitude, 2) : '—') }}</td>
                        <td class="td">{{ $e->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="td py-8 text-center text-slate-400">Belum ada peristiwa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-info :paginator="$events" />
</div>
@endsection

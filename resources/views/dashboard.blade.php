@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
@php
    $t = $summary['totals'];
    $r = $summary['rates'];
    $cards = [
        ['Total Shipments', $t['total'], '📦', 'bg-sky-100'],
        ['In Transit', $t['in_transit'], '🚚', 'bg-blue-100'],
        ['Delivered', $t['delivered'], '✅', 'bg-emerald-100'],
        ['Delayed', $t['delayed'], '⏱️', 'bg-orange-100'],
        ['Open Exceptions', $t['open_exceptions'], '⚠️', 'bg-red-100'],
    ];
@endphp

<div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
    @foreach ($cards as [$label, $value, $icon, $bg])
        <div class="card flex items-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-full text-xl {{ $bg }}">{{ $icon }}</div>
            <div><div class="text-xs text-slate-500">{{ $label }}</div><div class="text-2xl font-semibold">{{ $value }}</div></div>
        </div>
    @endforeach
</div>

<div class="grid gap-4 lg:grid-cols-3">
    <div class="card">
        <h2 class="font-semibold">Shipments by Status</h2>
        <p class="mb-3 text-xs text-slate-500">Live from the database</p>
        <div class="h-64"><canvas id="statusChart"></canvas></div>
    </div>
    <div class="card">
        <h2 class="font-semibold">Delay Rate by Carrier</h2>
        <p class="mb-3 text-xs text-slate-500">Delayed shipments per carrier</p>
        @if (count($summary['by_carrier']) === 0)
            <p class="py-16 text-center text-sm text-slate-400">No shipment data yet.</p>
        @else
            <div class="relative mx-auto h-48 w-48"><canvas id="carrierChart"></canvas>
                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                    <div class="text-xl font-semibold">{{ $r['delay_rate_percent'] }}%</div><div class="text-[10px] text-slate-500">Average delay rate</div>
                </div>
            </div>
            <ul class="mt-3 space-y-1 text-xs">
                @foreach ($summary['by_carrier'] as $row)
                    <li class="flex justify-between"><span>{{ $row['carrier'] }}</span><span class="text-slate-500">{{ $row['delayed'] }}/{{ $row['total'] }} · {{ $row['delay_rate'] }}%</span></li>
                @endforeach
            </ul>
        @endif
    </div>
    <div class="card">
        <h2 class="font-semibold">Shipment Map</h2>
        <p class="mb-3 text-xs text-slate-500">Latest position of in-transit shipments</p>
        <div id="dashMap" class="h-64 rounded-lg"></div>
    </div>
</div>

<div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
    @foreach ([
        ['Delay rate', $r['delay_rate_percent'].'%'],
        ['Exception rate', $r['exception_rate_percent'].'%'],
        ['On-time delivery rate', $r['on_time_delivery_rate_percent'] !== null ? $r['on_time_delivery_rate_percent'].'%' : '—'],
        ['Avg delay duration', $r['average_delay_minutes'] !== null ? App\Services\EtaService::formatDuration($r['average_delay_minutes']) : '—'],
        ['Avg exception resolution', $r['average_exception_resolution_hours'] !== null ? $r['average_exception_resolution_hours'].' h' : '—'],
    ] as [$label, $value])
        <div class="card"><div class="text-xs text-slate-500">{{ $label }}</div><div class="text-xl font-semibold">{{ $value }}</div></div>
    @endforeach
</div>

<div class="card">
    <div class="mb-3 flex items-center justify-between">
        <div><h2 class="font-semibold">Recent Shipments</h2><p class="text-xs text-slate-500">Latest 5 shipments</p></div>
        <a href="{{ route('shipments.index') }}" class="btn-secondary">View all</a>
    </div>
    @include('partials.shipment-table', ['rows' => $recent])
</div>
@endsection

@push('scripts')
<script id="dash-data" type="application/json">@json(['byStatus' => $summary['by_status'], 'byCarrier' => $summary['by_carrier'], 'points' => $mapPoints])</script>
<script>
    const data = JSON.parse(document.getElementById('dash-data').textContent);

    const colors = { CREATED: '#94a3b8', BOOKED: '#818cf8', PICKED_UP: '#38bdf8', IN_TRANSIT: '#1d7fb8', DELIVERED: '#22b573', CANCELLED: '#6b7280' };
    new Chart(document.getElementById('statusChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(data.byStatus).map(s => s.replace('_', ' ')),
            datasets: [{ data: Object.values(data.byStatus), backgroundColor: Object.keys(data.byStatus).map(s => colors[s]), borderRadius: 4 }],
        },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
    });

    const carrierCanvas = document.getElementById('carrierChart');
    if (carrierCanvas) {
        const palette = ['#1d7fb8', '#f08a24', '#9aa3ad', '#22b573', '#8b5cf6', '#e11d48'];
        const delayed = data.byCarrier.map(c => c.delayed);
        const empty = delayed.every(v => v === 0);
        new Chart(carrierCanvas, {
            type: 'doughnut',
            data: {
                labels: data.byCarrier.map(c => c.carrier),
                datasets: [{ data: empty ? data.byCarrier.map(() => 1) : delayed, backgroundColor: palette, borderWidth: 2 }],
            },
            options: { cutout: '68%', plugins: { legend: { display: false } } },
        });
    }

    CargoMap.dashboard('dashMap', data.points);
</script>
@endpush

@extends('layouts.app')
@section('title', 'Dasbor')
@section('heading', 'Dasbor')

@section('content')
@php
    $t = $summary['totals'];
    $r = $summary['rates'];
    $cards = [
        ['Total Pengiriman', $t['total'], '📦', 'bg-sky-100'],
        ['Dalam Perjalanan', $t['in_transit'], '🚚', 'bg-blue-100'],
        ['Terkirim', $t['delivered'], '✅', 'bg-emerald-100'],
        ['Terlambat', $t['delayed'], '⏱️', 'bg-orange-100'],
        ['Pengecualian Terbuka', $t['open_exceptions'], '⚠️', 'bg-red-100'],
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

<div class="grid gap-4 sm:grid-cols-3">
    @foreach (\App\Enums\TransportMode::cases() as $m)
        <a href="{{ route('shipments.index', ['transport_mode' => $m->value]) }}" class="card flex items-center gap-4 transition hover:shadow-lg">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl text-3xl {{ $m->pillClasses() }}" aria-hidden="true">{{ $m->icon() }}</div>
            <div class="flex-1"><div class="text-xs text-slate-500">{{ $m->label() }}</div>
                <div class="text-2xl font-semibold">{{ $summary['by_mode'][$m->value]['total'] }} <span class="text-sm font-normal text-slate-400">pengiriman</span></div>
                <div class="text-xs text-slate-500">{{ $summary['by_mode'][$m->value]['in_transit'] }} dalam perjalanan sekarang</div></div>
        </a>
    @endforeach
</div>

<div class="grid gap-4 lg:grid-cols-2">
    <div class="card">
        <h2 class="text-lg font-semibold">Pengiriman Berdasarkan Status</h2>
        <p class="mb-2 text-xs text-slate-500">Ringkasan pengiriman berdasarkan status</p>
        <div class="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
            <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm" style="background:#2563eb"></i>Dalam Perjalanan ({{ $t['in_transit'] }})</span>
            <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm" style="background:#10b981"></i>Terkirim ({{ $t['delivered'] }})</span>
            <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm" style="background:#f59e0b"></i>Terlambat ({{ $t['delayed'] }})</span>
            <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-sm" style="background:#dc2626"></i>Pengecualian Terbuka ({{ $t['open_exceptions'] }})</span>
        </div>
        <div class="relative h-60">
            <canvas id="statusChart"></canvas>
            <div class="absolute bottom-6 right-0 rounded-lg bg-sky-50 px-4 py-2 text-center">
                <div class="text-2xl font-semibold text-brand-600">{{ $t['total'] }}</div>
                <div class="text-[11px] text-slate-600">Total Pengiriman</div>
            </div>
        </div>
    </div>
    <div class="card">
        <h2 class="text-lg font-semibold">Tingkat Keterlambatan per Pengangkut</h2>
        <p class="mb-3 text-xs text-slate-500">Sebaran tingkat keterlambatan antar pengangkut</p>
        @if (count($summary['by_carrier']) === 0)
            <p class="py-16 text-center text-sm text-slate-400">Belum ada data pengiriman.</p>
        @else
            @php
                $palette = ['#2563eb', '#f59e0b', '#94a3b8', '#10b981', '#8b5cf6', '#e11d48'];
                $totalDelayed = collect($summary['by_carrier'])->sum('delayed');
            @endphp
            <div class="flex items-center gap-4">
                <div class="relative h-44 w-44 shrink-0"><canvas id="carrierChart"></canvas>
                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                        <div class="text-2xl font-semibold">{{ $r['delay_rate_percent'] }}%</div><div class="text-[10px] leading-tight text-slate-500">Rata-rata<br>Tingkat Keterlambatan</div>
                    </div>
                </div>
                <ul class="min-w-0 flex-1 space-y-2 text-sm">
                    @foreach ($summary['by_carrier'] as $i => $row)
                        <li class="flex items-center justify-between gap-2" title="{{ $row['delayed'] }} delayed of {{ $row['total'] }} shipments ({{ $row['delay_rate'] }}% delay rate)">
                            <span class="flex min-w-0 items-center gap-2"><i class="inline-block h-3 w-3 shrink-0 rounded-sm" style="background: {{ $palette[$i % count($palette)] }}"></i><span class="truncate">{{ $row['carrier'] }}</span></span>
                            <span class="text-slate-500">{{ $totalDelayed > 0 ? round($row['delayed'] / $totalDelayed * 100) : 0 }}%</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
    <div class="card lg:col-span-2">
        <h2 class="text-lg font-semibold">Peta Pengiriman</h2>
        <p class="mb-3 text-xs text-slate-500">Posisi kendaraan langsung (✈️ udara · 🚢 laut · 🚚 darat) dan semua lokasi tersimpan. Klik kendaraan untuk melihat rutenya, atau cari tempat di peta.</p>
        <div id="dashMap" class="map-box map-compact"></div>
    </div>
</div>

<div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
    @foreach ([
        ['Tingkat keterlambatan', $r['delay_rate_percent'].'%'],
        ['Tingkat pengecualian', $r['exception_rate_percent'].'%'],
        ['Tingkat ketepatan waktu', $r['on_time_delivery_rate_percent'] !== null ? $r['on_time_delivery_rate_percent'].'%' : '—'],
        ['Rata-rata durasi terlambat', $r['average_delay_minutes'] !== null ? App\Services\EtaService::formatDuration($r['average_delay_minutes']) : '—'],
        ['Rata-rata penyelesaian pengecualian', $r['average_exception_resolution_hours'] !== null ? $r['average_exception_resolution_hours'].' jam' : '—'],
    ] as [$label, $value])
        <div class="card"><div class="text-xs text-slate-500">{{ $label }}</div><div class="text-xl font-semibold">{{ $value }}</div></div>
    @endforeach
</div>

<div class="card">
    <div class="mb-3 flex items-center justify-between">
        <div><h2 class="text-lg font-semibold">Pengiriman Terbaru</h2><p class="text-xs text-slate-500">Ringkasan langsung {{ auth()->user()->isCustomer() ? 'milik Anda' : 'semua' }} pengiriman</p></div>
        <div class="flex gap-2">
            <a href="{{ route('shipments.index') }}" class="btn-secondary">⚲ Filter</a>
            @if (auth()->user()->isStaff())<a href="{{ route('reports.export') }}" class="btn-secondary">⬇ Ekspor</a>@endif
            <a href="{{ route('shipments.index') }}" class="btn-primary">Lihat semua</a>
        </div>
    </div>
    @include('partials.shipment-table', ['rows' => $recent])
</div>
@endsection

@push('scripts')
@php
    $dashData = [
        'totals' => $summary['totals'],
        'byStatus' => $summary['by_status'],
        'byCarrier' => $summary['by_carrier'],
        'map' => $mapData + ['pollUrl' => route('map.data'), 'searchUrl' => route('map.search')],
    ];
@endphp
<script id="dash-data" type="application/json">@json($dashData)</script>
<script>
    const data = JSON.parse(document.getElementById('dash-data').textContent);

    new Chart(document.getElementById('statusChart'), {
        type: 'bar',
        data: {
            labels: ['Dalam Perjalanan', 'Delivered', 'Delayed', 'Open Exceptions'],
            datasets: [{
                data: [data.totals.in_transit, data.totals.delivered, data.totals.delayed, data.totals.open_exceptions],
                backgroundColor: ['#2563eb', '#10b981', '#f59e0b', '#dc2626'],
                borderRadius: 4, maxBarThickness: 48,
            }],
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });

    const carrierCanvas = document.getElementById('carrierChart');
    if (carrierCanvas) {
        const palette = ['#2563eb', '#f59e0b', '#94a3b8', '#10b981', '#8b5cf6', '#e11d48'];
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

    CargoMap.dashboard('dashMap', data.map);
</script>
@endpush

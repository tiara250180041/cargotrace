@extends('layouts.app')
@section('title', 'Detail Transaksi')
@section('heading', 'Detail Transaksi')

@section('content')
@php
    $rows = [
        'ID Transaksi' => $payment->transaction_code,
        'Pengiriman' => ($payment->shipment?->shipment_number ?? '—').' ('.($payment->shipment?->origin?->city ?? '—').' → '.($payment->shipment?->destination?->city ?? '—').')',
        'Dibayar oleh' => $payment->user?->name ?? '—',
        'Metode pembayaran' => \App\Support\Label::of($payment->method),
        'Jumlah bayar' => 'Rp '.number_format($payment->amount, 0, ',', '.'),
        'Tanggal dibuat' => $payment->created_at?->translatedFormat('d F Y H:i') ?? '—',
        'Tanggal dibayar' => $payment->paid_at?->translatedFormat('d F Y H:i') ?? '—',
    ];
@endphp
<div class="grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-semibold">Ringkasan</h2><x-status-badge :status="$payment->status" />
        </div>
        <dl class="divide-y divide-slate-100 text-sm">
            @foreach ($rows as $k => $v)
                <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">{{ $k }}</dt><dd class="text-right font-medium">{{ $v }}</dd></div>
            @endforeach
            @if ($payment->method === 'CARD')
                <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">Kartu</dt><dd class="text-right font-medium">{{ $payment->card_brand }} •••• {{ $payment->card_last4 }}</dd></div>
                <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">Pemegang kartu</dt><dd class="text-right font-medium">{{ $payment->card_holder ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">Masa berlaku</dt><dd class="text-right font-medium">{{ $payment->card_expiry ?? '—' }}</dd></div>
            @endif
            @if ($payment->failure_reason)
                <div class="flex justify-between gap-4 py-2"><dt class="text-slate-500">Alasan gagal</dt><dd class="text-right font-medium text-red-600">{{ $payment->failure_reason }}</dd></div>
            @endif
        </dl>
        <div class="mt-5 flex flex-wrap gap-3">
            <a href="{{ route('payments.index') }}" class="btn border border-slate-300 bg-white text-slate-600">← Kembali ke transaksi</a>
            @if ($payment->shipment)<a href="{{ route('shipments.show', $payment->shipment) }}" class="btn border border-slate-300 bg-white text-brand-600">Lihat pengiriman</a>@endif
            @if ($payment->status === 'FAILED')<a href="{{ route('payments.create', ['shipment' => $payment->shipment_id]) }}" class="btn-primary">Coba bayar lagi</a>@endif
        </div>
    </div>

    <div class="card">
        @if ($payment->method === 'BANK_TRANSFER')
            <h2 class="mb-3 font-semibold">Transfer bank {{ $payment->bank_name }}</h2>
            <p class="text-xs text-slate-500">Nomor virtual account</p>
            <p class="my-1 font-mono text-xl font-bold tracking-wider">{{ $payment->va_number }}</p>
            <p class="text-sm text-slate-500">Transfer tepat <strong>Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong>@if ($payment->expires_at) sebelum {{ $payment->expires_at->translatedFormat('d M Y H:i') }}@endif.</p>
        @elseif ($payment->method === 'QRIS')
            <h2 class="mb-3 font-semibold">Pembayaran QRIS</h2>
            @php
                // Pola dekoratif deterministik dari kode referensi (BUKAN kode QR yang bisa dipindai).
                $seed = crc32((string) $payment->qris_ref); $n = 21; $cells = '';
                for ($y = 0; $y < $n; $y++) { for ($x = 0; $x < $n; $x++) {
                    $finder = ($x < 7 && $y < 7) || ($x > 13 && $y < 7) || ($x < 7 && $y > 13);
                    if ($finder) { $edge = in_array($x % 14, [0, 6]) || in_array($y % 14, [0, 6]); $core = ($x % 14 >= 2 && $x % 14 <= 4 && $y % 14 >= 2 && $y % 14 <= 4); $on = $edge || $core; }
                    else { $seed = ($seed * 1103515245 + 12345) & 0x7fffffff; $on = ($seed >> 16) % 2 === 0; }
                    if ($on) { $cells .= '<rect x="'.$x.'" y="'.$y.'" width="1" height="1"/>'; }
                } }
            @endphp
            <svg viewBox="-1 -1 23 23" class="mx-auto h-44 w-44 rounded-lg border border-slate-200 bg-white p-1" role="img" aria-label="QRIS simulasi">{!! $cells !!}</svg>
            <p class="mt-2 text-center text-xs text-slate-500">Referensi: {{ $payment->qris_ref }}<br>Gambar simulasi, bukan kode QR sungguhan.</p>
            @if ($payment->expires_at)<p class="mt-1 text-center text-xs text-slate-500">Berlaku sampai {{ $payment->expires_at->translatedFormat('H:i') }}</p>@endif
        @else
            <h2 class="mb-3 font-semibold">Kartu</h2>
            <p class="text-sm text-slate-500">Data kartu lengkap dan CVV tidak disimpan. Hanya 4 digit terakhir yang tercatat.</p>
        @endif

        @if ($payment->isPending())
            <form method="POST" action="{{ route('payments.confirm', $payment) }}" class="mt-5" onsubmit="return confirm('Simulasikan pembayaran ini sudah dibayar?')">@csrf
                <button class="btn-primary w-full">Saya sudah bayar (simulasi)</button>
            </form>
        @endif
    </div>
</div>
@endsection

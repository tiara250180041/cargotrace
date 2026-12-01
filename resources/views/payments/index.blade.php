@extends('layouts.app')
@section('title', 'Transaksi')
@section('heading', 'Transaksi')

@section('content')
<div class="card">
    <form method="GET" class="grid gap-3 sm:grid-cols-5">
        <div class="sm:col-span-2"><label class="label">Cari</label>
            <input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="ID transaksi atau nomor pengiriman"></div>
        <div><label class="label">Status</label>
            <select name="status" class="input"><option value="">Semua</option>
                @foreach (\App\Models\Payment::STATUSES as $s)<option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ \App\Support\Label::of($s) }}</option>@endforeach</select></div>
        <div><label class="label">Metode</label>
            <select name="method" class="input"><option value="">Semua</option>
                @foreach (\App\Models\Payment::METHODS as $s)<option value="{{ $s }}" @selected(($filters['method'] ?? '') === $s)>{{ \App\Support\Label::of($s) }}</option>@endforeach</select></div>
        <div class="flex items-end gap-2"><button class="btn-primary">Cari</button><a href="{{ route('payments.index') }}" class="btn border border-slate-300 bg-white text-slate-600">Reset</a></div>
    </form>
</div>

<div class="card overflow-x-auto">
    <div class="mb-3 flex items-center justify-between">
        <h2 class="font-semibold">Daftar transaksi</h2>
        <a href="{{ route('payments.create') }}" class="btn-primary text-sm">+ Pembayaran baru</a>
    </div>
    <table class="min-w-full divide-y divide-slate-100">
        <thead class="bg-slate-50"><tr>
            <th class="th">ID Transaksi</th><th class="th">Nama Pengiriman</th><th class="th">Metode Pembayaran</th>
            <th class="th text-right">Jumlah Bayar</th><th class="th">Status</th><th class="th">Tanggal</th><th class="th"></th>
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($payments as $p)
                <tr>
                    <td class="td font-mono text-xs font-semibold">{{ $p->transaction_code }}</td>
                    <td class="td">
                        <span class="font-medium">{{ $p->shipment?->shipment_number ?? '—' }}</span>
                        <span class="block text-xs text-slate-500">{{ $p->shipment?->origin?->city ?? '—' }} → {{ $p->shipment?->destination?->city ?? '—' }}</span>
                    </td>
                    <td class="td">{{ \App\Support\Label::of($p->method) }}@if ($p->card_last4) <span class="block text-xs text-slate-500">{{ $p->card_brand }} •••• {{ $p->card_last4 }}</span>@elseif ($p->bank_name)<span class="block text-xs text-slate-500">{{ $p->bank_name }}</span>@endif</td>
                    <td class="td text-right font-medium">Rp {{ number_format($p->amount, 0, ',', '.') }}</td>
                    <td class="td"><x-status-badge :status="$p->status" /></td>
                    <td class="td whitespace-nowrap text-sm">{{ $p->created_at?->translatedFormat('d M Y H:i') ?? '—' }}</td>
                    <td class="td text-right"><a href="{{ route('payments.show', $p) }}" class="btn border border-slate-300 bg-white px-3 py-1 text-xs text-brand-600">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="td py-10 text-center text-slate-500">Belum ada data</td></tr>
            @endforelse
        </tbody>
    </table>
    <x-pagination-info :paginator="$payments" />
</div>
@endsection

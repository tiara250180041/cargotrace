@extends('layouts.app')
@section('title', 'Exceptions')
@section('heading', 'Exceptions')

@section('content')
<div class="card">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <div><label class="label">Status</label>
            <select name="status" class="input"><option value="">Semua</option>
                @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($currentStatus === $s->value)>{{ $s->label() }}</option>@endforeach
            </select></div>
        <button class="btn-primary">Filter</button>
    </form>
</div>

<div class="card">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50"><tr><th class="th">Pengiriman</th><th class="th">Jenis</th><th class="th">Tingkat Keparahan</th><th class="th">Status</th><th class="th">Terdeteksi</th><th class="th">Selesai</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($exceptions as $ex)
                    <tr>
                        <td class="td"><a class="text-brand-600 hover:underline" href="{{ route('shipments.show', $ex->shipment_id) }}">{{ $ex->shipment->shipment_number }}</a></td>
                        <td class="td">{{ $ex->type->label() }}</td>
                        <td class="td"><x-status-badge :status="$ex->severity" /></td>
                        <td class="td"><x-status-badge :status="$ex->status" /></td>
                        <td class="td whitespace-nowrap">{{ $ex->detected_at->format('Y-m-d H:i') }}</td>
                        <td class="td whitespace-nowrap">{{ $ex->resolved_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td py-8 text-center text-slate-400">Tidak ada pengecualian.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-info :paginator="$exceptions" />
</div>
@endsection

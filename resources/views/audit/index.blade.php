@extends('layouts.app')
@section('title', 'Audit Log')
@section('heading', 'Audit Log')

@section('content')
<div class="card">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50"><tr><th class="th">Waktu</th><th class="th">Pelaku</th><th class="th">Aksi</th><th class="th">Entitas</th><th class="th">Lama</th><th class="th">Baru</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr class="align-top">
                        <td class="td whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                        <td class="td">{{ $log->user?->name ?? 'system' }}</td>
                        <td class="td font-medium">{{ $log->action }}</td>
                        <td class="td">{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                        <td class="td"><code class="text-xs text-slate-500">{{ $log->old_values ? json_encode($log->old_values) : '—' }}</code></td>
                        <td class="td"><code class="text-xs text-slate-500">{{ $log->new_values ? json_encode($log->new_values) : '—' }}</code></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td py-8 text-center text-slate-400">Belum ada catatan audit.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-info :paginator="$logs" />
</div>
@endsection

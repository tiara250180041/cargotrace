@extends('layouts.app')
@section('title', 'Audit Log')
@section('heading', 'Audit Log')

@section('content')
<div class="card">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50"><tr><th class="th">Time</th><th class="th">Actor</th><th class="th">Action</th><th class="th">Entity</th><th class="th">Old</th><th class="th">New</th></tr></thead>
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
                    <tr><td colspan="6" class="td py-8 text-center text-slate-400">No audit entries.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination-info :paginator="$logs" />
</div>
@endsection

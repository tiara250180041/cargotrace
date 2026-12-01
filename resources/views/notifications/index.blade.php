@extends('layouts.app')
@section('title', 'Notifications')
@section('heading', 'Notifications')

@section('content')
<div class="card">
    <div class="mb-3 flex items-center justify-between">
        <h2 class="font-semibold">Notifikasi Anda</h2>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn-secondary">Tandai semua sudah dibaca</button></form>
    </div>
    <ul class="divide-y divide-slate-100">
        @forelse ($notifications as $n)
            <li class="flex items-start justify-between gap-3 py-3 {{ $n->read_at ? 'opacity-60' : '' }}">
                <div>
                    <div class="font-medium">{{ $n->title }} @unless($n->read_at)<span class="ml-1 rounded-full bg-red-500 px-1.5 text-[10px] text-white">baru</span>@endunless</div>
                    <p class="text-sm text-slate-600">{{ $n->message }}</p>
                    <p class="text-xs text-slate-400">{{ $n->created_at->format('Y-m-d H:i') }}
                        @if($n->shipment) · <a class="text-brand-600 hover:underline" href="{{ route('shipments.show', $n->shipment_id) }}">{{ $n->shipment->shipment_number }}</a>@endif</p>
                </div>
                @unless ($n->read_at)
                    <form method="POST" action="{{ route('notifications.read', $n) }}">@csrf<button class="text-xs text-slate-500 underline">Tandai dibaca</button></form>
                @endunless
            </li>
        @empty
            <li class="py-8 text-center text-slate-400">Belum ada notifikasi.</li>
        @endforelse
    </ul>
    <x-pagination-info :paginator="$notifications" />
</div>
@endsection

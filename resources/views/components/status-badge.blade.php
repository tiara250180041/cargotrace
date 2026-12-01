@props(['status'])
@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $colors = [
        'CREATED' => 'bg-slate-100 text-slate-700',
        'BOOKED' => 'bg-indigo-100 text-indigo-700',
        'PICKED_UP' => 'bg-sky-100 text-sky-700',
        'IN_TRANSIT' => 'bg-blue-600 text-white',
        'DELIVERED' => 'bg-emerald-600 text-white',
        'CANCELLED' => 'bg-gray-500 text-white',
        'OPEN' => 'bg-red-100 text-red-700',
        'INVESTIGATING' => 'bg-amber-100 text-amber-800',
        'RESOLVED' => 'bg-emerald-100 text-emerald-700',
        'LOW' => 'bg-yellow-100 text-yellow-800',
        'MEDIUM' => 'bg-orange-100 text-orange-800',
        'HIGH' => 'bg-red-600 text-white',
        'DELAYED' => 'bg-red-600 text-white',
        'SUCCESS' => 'bg-emerald-600 text-white',
        'PENDING' => 'bg-amber-100 text-amber-800',
        'FAILED' => 'bg-red-600 text-white',
        'ON TIME' => 'bg-emerald-100 text-emerald-700',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide '.($colors[$value] ?? 'bg-slate-100 text-slate-700')]) }}>{{ \App\Support\Label::of($value) }}</span>

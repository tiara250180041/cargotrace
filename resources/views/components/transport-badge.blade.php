@props(['mode', 'label' => true])
@php
    $m = $mode instanceof \App\Enums\TransportMode ? $mode : (\App\Enums\TransportMode::tryFrom((string) $mode) ?? \App\Enums\TransportMode::SEA);
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium '.$m->pillClasses()]) }} title="{{ $m->label() }}">
    <span aria-hidden="true">{{ $m->icon() }}</span>@if ($label)<span>{{ $m->shortLabel() }}</span>@else<span class="sr-only">{{ $m->label() }}</span>@endif
</span>

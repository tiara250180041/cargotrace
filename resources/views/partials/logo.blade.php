@props(['size' => 40])
{{-- CargoTrace logo: container ship on waves, rounded gradient tile (original artwork). --}}
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 48 48" role="img" aria-label="CargoTrace logo" class="shrink-0 drop-shadow">
    <defs><linearGradient id="ctLogoGrad{{ $size }}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2563eb"/><stop offset="1" stop-color="#06b6d4"/></linearGradient></defs>
    <rect width="48" height="48" rx="12" fill="url(#ctLogoGrad{{ $size }})"/>
    <g fill="#fff">
        <rect x="13" y="13" width="7" height="6" rx="1"/><rect x="21" y="13" width="7" height="6" rx="1" opacity=".85"/><rect x="29" y="13" width="6" height="6" rx="1" opacity=".7"/>
        <rect x="17" y="20" width="7" height="6" rx="1" opacity=".9"/><rect x="25" y="20" width="7" height="6" rx="1"/>
        <path d="M8 28h32l-4.5 8.5a3 3 0 0 1-2.6 1.5H15.1a3 3 0 0 1-2.6-1.5L8 28z"/>
    </g>
    <path d="M6 41.5c3 0 3-1.6 6-1.6s3 1.6 6 1.6 3-1.6 6-1.6 3 1.6 6 1.6 3-1.6 6-1.6 3 1.6 6 1.6 3-1.6 6-1.6 3 1.6 6 1.6" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" opacity=".75"/>
</svg>

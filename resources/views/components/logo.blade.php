@props(['variant' => 'color', 'size' => 34, 'wordmark' => true])

@php
    $tile = $variant === 'light' ? '#ffffff' : '#4338ca';
    $cell = $variant === 'light' ? '#4338ca' : '#ffffff';
@endphp

<span {{ $attributes->class(['brand', 'brand-light' => $variant === 'light']) }}>
    <svg class="brand-mark" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 64 64" aria-hidden="true" focusable="false">
        <rect width="64" height="64" rx="16" fill="{{ $tile }}"/>
        <g fill="{{ $cell }}">
            <rect x="15" y="10.5" width="7" height="7" rx="1.5"/>
            <rect x="24" y="10.5" width="7" height="7" rx="1.5"/>
            <rect x="33" y="10.5" width="7" height="7" rx="1.5"/>
            <rect x="15" y="19.5" width="7" height="7" rx="1.5"/>
            <rect x="42" y="19.5" width="7" height="7" rx="1.5"/>
            <rect x="15" y="28.5" width="7" height="7" rx="1.5"/>
            <rect x="24" y="28.5" width="7" height="7" rx="1.5"/>
            <rect x="33" y="28.5" width="7" height="7" rx="1.5"/>
            <rect x="15" y="37.5" width="7" height="7" rx="1.5"/>
        </g>
        <rect x="15" y="46.5" width="7" height="7" rx="1.5" fill="#f59e0b"/>
    </svg>
    @if ($wordmark)
        <span class="brand-word"><b>SIMASI</b><span>PARKIR</span></span>
    @endif
</span>

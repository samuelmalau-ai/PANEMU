@props([
    'href' => route('home'),
    'subtitle' => null,
    'showTagline' => true,
    'size' => 'md',
    'hideTextOnMobile' => false,
])

@php
    $logoClasses = $size === 'sm' ? 'h-10' : 'h-12';
@endphp

<a {{ $attributes->merge(['href' => $href, 'class' => 'group flex shrink-0 items-center gap-2.5']) }} aria-label="PANEMU, beranda">
    <img
        src="{{ asset('images/panemu-logo.png') }}"
        alt=""
        @class([$logoClasses, 'w-auto shrink-0 object-contain transition duration-150 group-hover:scale-105'])
    >
    @if ($subtitle || $showTagline)
        <span @class(['flex-col', 'hidden sm:flex' => $hideTextOnMobile, 'flex' => !$hideTextOnMobile])>
            @if ($subtitle)
                <span class="text-[11px] font-semibold leading-tight text-panemu-muted">{{ $subtitle }}</span>
            @else
                <span class="hidden text-[10px] font-medium tracking-wide text-panemu-muted lg:block">Connecting Farmers to Better Markets.</span>
            @endif
        </span>
    @endif
</a>

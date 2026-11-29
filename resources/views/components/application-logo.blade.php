@props([
    'dark' => false,
])

@php
    $svgSrc = $dark ? asset('images/Logo_revisi_dark.svg') : asset('images/Logo_revisi.svg');
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center']) }}>
    <img src="{{ $svgSrc }}"
         alt="LapangIn Logo"
         width="180"
         height="41"
         fetchpriority="high"
         decoding="async"
         class="h-10 sm:h-11 w-auto object-contain shrink-0"
         onerror="this.onerror=null; this.src='{{ asset('images/Logo_revisi.png') }}';">
</div>

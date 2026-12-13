<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $rawPageTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $fullPageTitle = $rawPageTitle !== ''
            ? (stripos($rawPageTitle, 'LapangIn') !== false ? $rawPageTitle : $rawPageTitle . ' • LapangIn')
            : 'LapangIn • Platform Sewa Lapangan Olahraga';
    @endphp
    <title>{{ $fullPageTitle }}</title>
    <meta name="description" content="Platform pemesanan dan jadwal lapangan olahraga modern berstandar kompetisi. Booking lapangan futsal, badminton, basket, dan mini soccer cepat dan mudah dengan DP 50% di LapangIn.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/02_Icon_App.svg') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/02_Icon_App.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/02_Icon_App.png') }}">

    @stack('head')

    <!-- Google Fonts: Plus Jakarta Sans (Non-blocking dengan display=swap) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" media="print" onload="this.media='all'" />
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" />
    </noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-[#f8f9ff] text-[#0b1c30] min-h-screen flex flex-col font-sans antialiased">

    {{-- Unified Pelanggan Navbar --}}
    @include('layouts.navigation-pelanggan')

    {{-- Main Content with Soft Cross-fade Container --}}
    <main id="app-main-content" class="flex-1 pt-20 transition-opacity duration-150 ease-out">
        @yield('content')
    </main>

    {{-- Unified Pelanggan Footer --}}
    @include('layouts.footer-pelanggan')

    {{-- Global GitHub-style Page Progress Bar & Smart Skeleton --}}
    @include('layouts.partials.page-skeleton')
</body>
</html>

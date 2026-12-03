<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'LapangIn' }}</title>
        <meta name="description" content="LapangIn — Platform reservasi dan jadwal lapangan olahraga modern.">
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/02_Icon_App.svg') }}">
        <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/02_Icon_App.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/02_Icon_App.png') }}">

        <!-- Google Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#f8f9ff] text-[#0b1c30] font-sans antialiased selection:bg-[#acf847] selection:text-[#102000] flex flex-col justify-between">
        {{ $slot }}
    </body>
</html>

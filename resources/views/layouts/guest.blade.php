<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    </head>
    <body class="tw-font-sans tw-ext-gray-900 tw-antialiased">
        <div class="tw-min-h-screen tw-flex tw-flex-col sm:tw-justify-center tw-items-center tw-pt-7 sm:tw-pt-0 tw-bg-gray-100">
            <div>
                <a href="{{ route('dashboard') }}">
                    <img src="{{ asset('build/sysad_logo_square.png') }}" alt="system advance">
                </a>
            </div>

            <div class="tw-mt-8">
                <h2>日報管理システム</h2>
            </div>

            <div class="tw-w-full sm:tw-max-w-md tw-mt-2 tw-px-6 tw-py-4 tw-bg-white tw-shadow-md tw-overflow-hidden sm:tw-rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>

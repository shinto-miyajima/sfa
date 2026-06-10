<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>SFA｜@yield('title')</title>

        <!-- Fonts -->
        <link href="https://fonts.gstatic.com" rel="preconnect">

        <script src="https://cdn.jsdelivr.net/npm/chart.js" ></script>
        @vite([
            'resources/sass/app.scss',
            'resources/js/app.js',
            'resources/js/daily.js',
            'resources/js/calendar.js',
            ])

        <!-- jQuery 最新版 -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" ></script>

        <!-- Select2 最新版 -->
        <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css"
        rel="stylesheet">

        <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js" ></script>

        @yield('head')
    </head>

    <body>
        @include('components.header')
        <main class="pt-5 h-100 container-fluid ps-0">
            <div class="d-flex pt-2 pe-sm-2 h-100">
                <div class="me-3 sidebar_space" id="sidebar_space">
                    @include('components.side')
                </div>
                <div class=" h-100 contents early_contents">
                    <div class="d-md-flex justify-content-between mt-4">
                        <h5 class="fw-bold">@yield('title')</h5>
                        <div class="me-md-2">@yield('main_button')</div>
                    </div>
                    @yield('content')
                </div>
            </div>
        </main>
        @include('components.footer')
    </body>
</html>

<!doctype html>
<html lang="ar" dir="rtl" data-turbo="false">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ config('app.site_name') }} منصة لحجز خدمات الصيانة">
    <title>@hasSection('title')@yield('title') | @endif{{ config('app.site_name') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @foreach (['app.js', 'servicehub-pages.js'] as $script)
        <script type="module" src="{{ asset('assets/'.$script) }}?v={{ filemtime(public_path('assets/'.$script)) }}"></script>
    @endforeach
    <script src="{{ asset('assets/theme.js') }}?v={{ filemtime(public_path('assets/theme.js')) }}" defer></script>

    @stack('styles')

    @foreach (['style.css', 'servicehub-pages.css', 'theme.css'] as $stylesheet)
        <x-public-stylesheet :file="$stylesheet" />
    @endforeach
    <x-public-stylesheet file="sallouh.css" />
    <script type="module" src="{{ asset('assets/sallouh.js') }}?v={{ filemtime(public_path('assets/sallouh.js')) }}"></script>
</head>

<body data-page="@yield('page_id')">
    @yield('content')
    @include('components.sallouh')

    @auth
        @include('components.archive-dialog')
        @if(config('instant.enabled') && auth()->user()->role === 'vendor'
            && auth()->user()->status === 'active' && auth()->user()->vendorProfile?->application_status === 'approved')
            @include('pages.instant.vendor-bubble')
        @endif
    @endauth

</body>

</html>

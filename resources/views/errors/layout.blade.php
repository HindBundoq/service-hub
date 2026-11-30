<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $code }} · {{ $heading }} | {{ config('app.site_name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/servicehub-pages.css') }}">
    <x-public-stylesheet file="sallouh.css" />
    <script type="module" src="{{ asset('assets/sallouh.js') }}?v={{ filemtime(public_path('assets/sallouh.js')) }}"></script>
</head>
<body>
    <main class="container hub-error-page">
        <section class="panel hub-error-panel" aria-labelledby="error-title">
            <a class="brand" href="{{ route('home') }}"><span class="brandmark">✓</span>{{ config('app.site_name') }}</a>
            <p class="hub-error-code"><bdi>{{ $code }}</bdi></p>
            <h1 id="error-title">{{ $heading }}</h1>
            <p class="muted">{{ $description }}</p>
            <div class="hero-actions">
                <a class="btn btn-yellow" href="{{ route('home') }}">العودة للرئيسية</a>
                <a class="btn btn-outline" href="{{ route('market.index') }}">تصفّح الخدمات</a>
            </div>
        </section>
    </main>
    @include('components.sallouh')
</body>
</html>

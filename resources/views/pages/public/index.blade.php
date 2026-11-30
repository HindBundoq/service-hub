@extends('layouts.app')
@section('title', 'الرئيسية')
@section('page_id', 'index')
@section('content')
@include('components.navbar')
<main class="home-page">
    @php
         
        $heroSlides = [
            ['plumber-2.jpg', 'فني سباكة يركّب وصلات أنابيب المياه', 'السباكة', 'center'],
            ['electrician.jpg', 'فني كهرباء يفحص لوحة التوزيع', 'الكهرباء', 'center 30%'],
            ['ac-technician.jpg', 'فني يفحص ضغط وحدة مكيف بأجهزة القياس', 'صيانة المكيفات', '28% 20%'],
            ['painter.jpg', 'دهّان يجهّز جدار الغرفة قبل الدهان', 'الدهان', '35% top'],
            ['solar.jpg', 'فني يركّب ألواح طاقة شمسية', 'الطاقة الشمسية', 'center 30%'],
            ['cleaning.jpg', 'عاملة تنظيف تنظف غرفة جلوس', 'التنظيف المتخصص', 'center 25%'],
        ];
    @endphp
    <section class="hero home-hero" data-hero-slider aria-roledescription="معرض صور" aria-label="صور من خدمات الصيانة">
        <div class="hero-bg" aria-hidden="true">
            @foreach ($heroSlides as $index => [$image, $alt, $label, $focus])
                <figure class="hero-slide {{ $index === 0 ? 'is-active' : '' }}" data-label="{{ $label }}">
                    <img src="{{ asset('assets/demo/hero/' . $image) }}" alt="{{ $alt }}" width="1920" height="960"
                        style="object-position: {{ $focus }}"
                        @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                </figure>
            @endforeach
        </div>

        <div class="container hero-full-inner">
            <div class="home-hero-copy">
                <span class="eyebrow">خدمات الصيانة بمكان واحد</span>
                <h1>عندك عطل؟ <span>صلّحها.</span></h1>
                <p>اختار خدمة الصيانة، قارن الفنيين وتقييماتهم، واحجز الموعد اللي بناسبك.</p>
                <div class="hero-actions">
                    <a class="btn btn-yellow" href="{{ route('instant.index') }}">صلّحها الآن <span aria-hidden="true">←</span></a>
                    <a class="btn btn-outline" href="#categories">تصفّح خدمات الصيانة</a>
                </div>
            </div>

            <div class="hero-controls">
                <span class="hero-current" data-hero-label aria-live="polite">{{ $heroSlides[0][2] }}</span>
                <div class="hero-dots">
                    @foreach ($heroSlides as $index => $slide)
                        <button type="button" class="{{ $index === 0 ? 'is-active' : '' }}" data-hero-dot="{{ $index }}"
                            aria-label="عرض صورة {{ $slide[2] }}"></button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="section home-service-categories" id="categories" aria-labelledby="home-categories-title">
        <div class="container">
            <div class="section-head">
                <h2 id="home-categories-title">شو بدك تصلّح اليوم؟</h2>
                <a class="btn btn-outline btn-sm" href="{{ route('categories.index') }}">كل الأقسام <span aria-hidden="true">←</span></a>
            </div>
            <div class="grid home-directory-grid">
                @foreach ($categories as $category)
                    <x-category-card :category="$category" />
                @endforeach
            </div>
        </div>
    </section>
    <section class="section home-process" id="how-it-works">
        <div class="container">
            <h2>كيف تعمل المنصة؟</h2>
            <ol class="home-process-list">
                <li><h3>اختار الخدمة</h3><p>حدّد نوع الصيانة اللي بدك إياها.</p></li>
                <li><h3>قارن الفنيين</h3><p>شوف الأسعار والتقييمات والأعمال السابقة.</p></li>
                <li><h3>احجز الموعد وتابع</h3><p>اختار الوقت اللي بناسبك وتابع حالة طلبك.</p></li>
            </ol>
        </div>
    </section>

    <section class="section home-technicians" id="vendors">
        <div class="container">
            <div class="section-head">
                <h2>فنيون على المنصة</h2>
                <a class="btn btn-outline btn-sm" href="{{ route('vendors.index') }}">عرض كل الفنيين <span aria-hidden="true">←</span></a>
            </div>
            <div class="grid home-directory-grid">
                @forelse ($vendors as $vendor)
                    <x-vendor-card :vendor="$vendor" />
                @empty
                    <p class="muted">لا يوجد فنيون متاحون حاليًا.</p>
                @endforelse
            </div>
        </div>
    </section>

    @if (auth()->guest() || (auth()->user()->role === 'customer' && auth()->user()->status === 'active'))
        <section class="section">
            <div class="container panel home-join">
                <div>
                    <h2>عندك خبرة بالصيانة؟</h2>
                    <p>انضم لفنيّي صلّحها وقدّم خدماتك على المنصة.</p>
                </div>
                <a class="btn btn-yellow" href="{{ route('vendor.apply') }}">قدّم طلب الانضمام</a>
            </div>
        </section>
    @endif
    <section class="section home-faq-section" id="faq">
        <div class="container">
            <div class="home-faq-layout">
                <div>
                    <h2>الأسئلة الأكثر تكرارًا</h2>
                    @include('components.home-faq')
                </div>
                <img class="home-faq-photo" src="{{ asset('assets/demo/directory/faq-assistance.jpg') }}"
                    alt="فني صيانة يشرح تفاصيل الإصلاح لأحد العملاء" width="800" height="600" loading="lazy">
            </div>
        </div>
    </section>
</main>
@include('components.footer')
@include('components.mobile-nav-public')
@endsection

@php
     
    $footerCategories = \App\Models\Category::where('is_deleted', false)->orderBy('id')->take(3)->get();
@endphp
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="brand" href="{{ route('home') }}"><span class="brandmark brandmark-home" aria-hidden="true"></span>{{ config('app.site_name') }}</a>
                <p class="muted">منصة لحجز خدمات الصيانة والإصلاح ومتابعة الطلبات بكل وضوح.</p>
            </div>
            <div>
                <b>الأقسام</b>
                @foreach ($footerCategories as $footerCategory)
                    <a href="{{ route('categories.show', $footerCategory) }}">{{ $footerCategory->name }}</a>
                @endforeach
                <a href="{{ route('categories.index') }}">كل الأقسام</a>
            </div>
            <div>
                <b>المنصة</b>
                <a href="{{ route('about') }}">من نحن</a>
                <a href="{{ route('how-it-works') }}">كيف تعمل المنصة</a>
                <a href="{{ route('market.index') }}">تصفّح الخدمات</a>
                <a href="{{ route('vendors.index') }}">دليل الفنيين</a>
                <a href="{{ route('vendor.apply') }}">انضم كفني</a>
            </div>
            <div>
                <b>المساعدة</b>
                <a href="{{ route('faq') }}">الأسئلة الشائعة</a>
                <a href="{{ route('contact') }}">تواصل معنا</a>
                @auth
                    <a href="{{ route('account.profile') }}">حسابي</a>
                @else
                    <a href="{{ route('login') }}">تسجيل الدخول</a>
                @endauth
            </div>
        </div>
        <div class="footer-bottom">
            <span>© {{ now()->year }} {{ config('app.site_name') }}</span>
            <a href="{{ route('home') }}">الصفحة الرئيسية <span aria-hidden="true">←</span></a>
        </div>
    </div>
</footer>

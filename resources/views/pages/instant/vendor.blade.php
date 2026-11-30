@extends('layouts.app')
@section('title', 'طلبات صلّحها الآن')
@include('pages.instant.styles')
@section('content')
@include('components.navbar')
<main class="container page-head stack instant-page instant-vendor-page">
    @include('pages.instant.hero', ['heading' => 'مساحة عمل الفني', 'availability' => $profile->instant_available])
    @include('pages.instant.feedback')
    <div class="instant-column" data-instant-live>
        <div class="instant-stats">
            <div @class(['panel', 'instant-nearby-stat', 'has-matches' => $matches->isNotEmpty()])>
                <a class="instant-nearby-link" href="#nearby-requests">طلبات قريبة <span aria-hidden="true">↓</span></a>
                <strong>{{ $matches->count() }}</strong>
                @if($matches->isEmpty())<small class="instant-stat-hint">{{ $profile->instant_available ? 'ستظهر هنا الطلبات المطابقة لموقعك وخدماتك.' : 'فعّل الاستقبال لتظهر لك الطلبات القريبة.' }}</small>@endif
            </div>
            <div class="panel">
                <span class="muted">عروض معلّقة</span>
                <strong>{{ $offers->total() }}</strong>
            </div>
            <div class="panel">
                <span class="muted">حجوزات فورية</span>
                <strong>{{ $bookings->total() }}</strong>
            </div>
        </div>
    </div>
    <p class="muted" data-instant-live-status role="status"></p>
    <div class="instant-vendor-workspace">
        <section class="panel instant-vendor-availability">
            <form class="instant-availability-form" method="POST" action="{{ route('instant.availability') }}" data-instant-availability="{{ auth()->id() }}" data-instant-refresh-location="{{ config('instant.location_update_seconds') }}" data-available="{{ $profile->instant_available ? 'true' : 'false' }}">
                @csrf
                <input type="hidden" name="instant_available" value="{{ $profile->instant_available ? '1' : '0' }}">
                <input type="hidden" name="latitude" value="{{ $profile->latitude }}">
                <input type="hidden" name="longitude" value="{{ $profile->longitude }}">
                <div class="instant-availability-main">
                    <div>
                        <h2>استقبال الطلبات</h2>
                        <p class="muted">يُستخدم موقعك لعرض الطلبات القريبة.</p>
                    </div>
                    <label class="instant-availability-switch">
                        <input type="checkbox" role="switch" data-instant-availability-toggle @checked($profile->instant_available)>
                        <span class="instant-switch-track" aria-hidden="true"></span>
                        <span class="instant-availability-label" data-instant-availability-label>{{ $profile->instant_available ? 'متاح لاستقبال الطلبات' : 'غير متاح حالياً' }}</span>
                    </label>
                </div>
                <div class="instant-vendor-manual-location">
                    <div class="instant-availability-details">
                        <span>نطاق التغطية: ٣–١٠ كم</span>
                        <span>آخر تحديث للموقع:
                            <time data-instant-location-updated datetime="{{ $profile->location_updated_at?->toIso8601String() ?? '' }}">
                                {{ $profile->location_updated_at?->timezone(\App\Models\Booking::SCHEDULE_TIMEZONE)->format('Y/m/d H:i') ?? 'لم يُحدّث الموقع بعد' }}
                            </time>
                        </span>
                    </div>
                    @include('pages.instant.location-picker')
                </div>
                <p class="instant-availability-status" data-instant-location-status role="status" aria-live="polite"></p>
            </form>
        </section>
    </div>
    <div data-instant-live>
        <div class="instant-vendor-work">
            @include('pages.instant.vendor-work')
        </div>
    </div>
    <div id="nearby-requests" data-instant-live>
        @include('pages.instant.vendor-requests')
    </div>
</main>
<script type="module" src="{{ asset('assets/instant.js') }}?v={{ filemtime(public_path('assets/instant.js')) }}"></script>
<script type="module" src="{{ asset('assets/instant-location-picker.js') }}?v={{ filemtime(public_path('assets/instant-location-picker.js')) }}"></script>
@endsection

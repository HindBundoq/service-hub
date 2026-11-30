@extends('layouts.app')

@section('title', $vendorService->service->name . '')
@section('page_id', 'service-details')

@section('content')
@include('components.navbar')

@php

    $categoryName = $vendorService->service->category->name ?? '';
    $cover = $vendorService->imageUrl() ?? \App\Services\VendorOfferImage::fallback($categoryName, $vendorService->id);

    $isCustomer = auth()->check()
        && auth()->user()->role === 'customer';
    $canBook = auth()->check() && auth()->user()->status === 'active' && (int) auth()->id() !== (int) $vendor->id;

     
    $bookableDays = collect($days)
        ->filter(fn ($day) => count($day['slots']) > 0)
        ->map(fn ($day) => $day + [
            'free' => collect($day['slots'])->where('taken', false)->count(),
        ])
        ->values();

    $hasSlots = $bookableDays->contains(fn ($day) => $day['free'] > 0);

     
    $slotsByDate = $bookableDays->keyBy(fn ($day) => $day['date']->toDateString());

    $firstFree = $bookableDays->first(fn ($day) => $day['free'] > 0);
    $firstFreeDate = $firstFree ? $firstFree['date']->toDateString() : '';
    $firstFreeLong = $firstFree
        ? $firstFree['date']->copy()->locale('ar_JO')->translatedFormat('l j F')
        : '';

     
    $windowFirst = $days[0]['date'];
    $windowLast = $days[count($days) - 1]['date'];
    $todayKey = $windowFirst->toDateString();

    $weekdayNames = ['سبت', 'أحد', 'إثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة'];

     
    $calendarMonths = [];
    $calendarStart = 0;
    $month = $windowFirst->copy()->startOfMonth();

    while ($month->lte($windowLast)) {
         
        $cells = array_fill(0, ($month->dayOfWeek + 1) % 7, null);

        for ($dayNumber = 1; $dayNumber <= $month->daysInMonth; $dayNumber++) {
            $cells[] = $month->copy()->addDays($dayNumber - 1)->locale('ar_JO');
        }

        $calendarMonths[] = [
            'key' => $month->format('Y-m'),
            'label' => $month->copy()->locale('ar_JO')->translatedFormat('F Y'),
            'cells' => $cells,
        ];

        if ($firstFreeDate !== '' && $month->format('Y-m') === substr($firstFreeDate, 0, 7)) {
            $calendarStart = count($calendarMonths) - 1;
        }

        $month = $month->copy()->addMonth();
    }

@endphp

<style>
    .service-details-page {
        --sd-ink: #202124;
        direction: rtl;
        min-height: 70vh;
        padding: 28px 0 64px;
        color: var(--sd-ink);
        background: var(--bg);
    }

    .service-details-page *,
    .service-details-page *::before,
    .service-details-page *::after {
        box-sizing: border-box;
    }

    .sd-container {
        width: min(1120px, calc(100% - 32px));
        margin-inline: auto;
    }

    .sd-breadcrumb {
        margin: 0 0 18px;
        color: var(--muted);
        font-size: 14px;
    }

    .sd-breadcrumb a {
        color: var(--sd-ink);
        text-decoration: none;
    }

    .sd-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(290px, .8fr);
        gap: 22px;
        align-items: start;
    }

    .sd-main,
    .sd-aside {
        display: grid;
        gap: 18px;
    }

    @media (width > 800px) {
        .sd-aside {
            position: sticky;
            inset-block-start: calc(var(--topbar-h, 74px) + 16px);
        }
    }

    .sd-card {
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: 17px;
        background: #fff;
        box-shadow: 0 8px 25px #20212408;
    }


    .sd-cover {
        display: block;
        width: 100%;
        height: 340px;
        background-color: var(--line);
        object-fit: cover;
    }

    .sd-card-content,
    .sd-aside-card {
        padding: 23px;
    }

    .sd-category {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 999px;
        color: var(--sd-ink);
        background: var(--yellow-soft);
        font-size: 13px;
        font-weight: 700;
    }

    .sd-title {
        margin: 13px 0 9px;
        font-size: clamp(25px, 3vw, 35px);
        line-height: 1.35;
    }

    .sd-description {
        margin: 0;
        color: var(--muted);
        line-height: 1.9;
        white-space: pre-line;
    }

    .sd-price-label {
        margin: 0 0 3px;
        color: var(--muted);
        font-size: 14px;
    }

    .sd-price {
        margin: 0 0 17px;
        color: var(--sd-ink);
        font-size: 30px;
        font-weight: 800;
    }

    .sd-button {
        display: block;
        width: 100%;
        padding: 12px 15px;
        border: 0;
        border-radius: 10px;
        color: var(--sd-ink);
        background: var(--yellow);
        text-align: center;
        text-decoration: none;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
        transition: background .15s ease;
    }

    .sd-button:hover {
        color: var(--sd-ink);
        background: var(--yellow-strong);
    }

    .sd-button-outline {
        margin-top: 10px;
        border: 1px solid var(--line);
        color: var(--sd-ink);
        background: #fff;
    }

    .sd-button-outline:hover {
        color: var(--sd-ink);
        background: var(--yellow-soft);
    }

    .sd-heading {
        margin: 0 0 15px;
        font-size: 19px;
    }

    .sd-vendor {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .sd-avatar {
        display: grid;
        flex: 0 0 52px;
        width: 52px;
        height: 52px;
        place-items: center;
        overflow: hidden;
        border-radius: 50%;
        color: var(--sd-ink);
        background: var(--yellow-soft);
        object-fit: cover;
        font-size: 20px;
        font-weight: 700;
    }

    .sd-vendor-name {
        margin: 0 0 4px;
        font-weight: 800;
    }

    .sd-muted {
        color: var(--muted);
        font-size: 14px;
    }

    .sd-rating {
        margin: 14px 0;
        color: var(--muted);
        font-size: 14px;
    }

    .sd-stars {
        color: #a8790c;
        font-weight: 800;
        white-space: nowrap;
    }

    .sd-booking-intro {
        margin: -4px 0 16px;
        color: var(--muted);
        font-size: 14px;
        line-height: 1.7;
    }

    .sd-day {
        margin: 18px 0 9px;
        font-size: 15px;
        font-weight: 800;
    }

    .sd-slots {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }

    .sd-slot {
        position: relative;
        display: block;
        cursor: pointer;
    }

    .sd-slot input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .sd-slot span {
        display: block;
        padding: 11px 8px;
        border: 1px solid var(--line);
        border-radius: 9px;
        background: #fff;
        text-align: center;
        direction: ltr;
        font-weight: 700;
        transition: .15s ease;
    }

    .sd-slot input:checked + span {
        border-color: var(--yellow);
        color: var(--sd-ink);
        background: var(--yellow-soft);
        box-shadow: 0 0 0 2px #ffd21f45;
    }

    .sd-slot input:focus-visible + span {
        outline: 3px solid var(--sd-ink);
    }

    .sd-review {
        padding: 14px 0;
        border-top: 1px solid var(--line);
    }

    .sd-review:first-of-type {
        border-top: 0;
    }

    .sd-review-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }

    .sd-review-comment {
        margin: 8px 0 0;
        color: var(--muted);
        line-height: 1.7;
    }

    .sd-review-pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 18px;
        font-size: 14px;
    }

    .sd-review-pagination a,
    .sd-review-pagination span {
        padding: 8px 12px;
        border: 1px solid var(--line);
        border-radius: 8px;
        color: var(--sd-ink);
        background: #fff;
        text-decoration: none;
    }

    .sd-review-pagination .sd-page-disabled {
        color: var(--muted);
        background: var(--bg);
    }

    @media (max-width: 800px) {
        .sd-layout {
            grid-template-columns: 1fr;
        }

        .sd-cover {
            height: 270px;
        }
    }

    @media (max-width: 520px) {
        .sd-container {
            width: min(100% - 24px, 1120px);
        }

        .sd-cover {
            height: 220px;
        }

        .sd-card-content,
        .sd-aside-card {
            padding: 17px;
        }
    }

    .service-details-page [hidden] {
        display: none;
    }

     
    .sd-booking-body {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, .8fr);
        gap: 20px;
        align-items: start;
    }

    .sd-cal-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 14px;
    }

    .sd-cal-title {
        font-size: 16px;
        font-weight: 800;
    }

    .sd-cal-nav {
        flex: 0 0 44px;
        width: 44px;
        height: 44px;
        border: 1px solid var(--line);
        border-radius: 11px;
        color: var(--sd-ink);
        background: #fff;
        font: inherit;
        font-size: 20px;
        line-height: 1;
        cursor: pointer;
        transition: .15s ease;
    }

    .sd-cal-nav:hover:not(:disabled) {
        border-color: var(--yellow);
        background: var(--yellow-soft);
    }

    .sd-cal-nav:disabled {
        color: var(--subtle);
        background: var(--bg);
        cursor: not-allowed;
    }

    .sd-cal-weekdays,
    .sd-cal-days {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 6px;
    }

    .sd-cal-weekdays {
        margin-bottom: 7px;
        color: var(--muted);
        text-align: center;
        font-size: 12px;
        font-weight: 700;
    }

    .sd-cal-blank {
        min-height: 44px;
    }

    .sd-cal-day {
        display: grid;
        align-content: center;
        justify-items: center;
        gap: 3px;
        min-height: 44px;
        padding: 4px 2px;
        border: 1px solid var(--line);
        border-radius: 11px;
        color: var(--sd-ink);
        background: #fff;
        font: inherit;
        font-size: 15px;
        font-weight: 800;
        cursor: pointer;
        transition: .15s ease;
    }

    .sd-cal-day:hover:not([aria-pressed="true"]) {
        border-color: var(--yellow);
        background: var(--yellow-soft);
    }

    .sd-cal-dot {
        width: 5px;
        height: 5px;
        border-radius: 50%;
        background: var(--teal);
    }

    .sd-cal-day.is-today {
        border-color: var(--yellow);
        border-style: dashed;
    }

    .sd-cal-day[aria-pressed="true"] {
        border-style: solid;
        border-color: var(--yellow-strong);
        color: var(--sd-ink);
        background: var(--yellow);
        box-shadow: 0 4px 12px #20212433;
    }

    .sd-cal-day[aria-pressed="true"] .sd-cal-dot {
        background: var(--sd-ink);
    }

    .sd-cal-day.is-off,
    .sd-cal-day.is-off:hover {
        border-color: transparent;
        color: var(--subtle);
        background: var(--bg);
        font-weight: 600;
        cursor: not-allowed;
    }

    .sd-cal-times {
        padding: 15px;
        border: 1px solid var(--line);
        border-radius: 13px;
        background: var(--bg);
    }

    .sd-cal-times-title {
        margin: 0 0 11px;
        font-size: 14px;
        font-weight: 800;
    }

    .sd-cal-slots {
        display: grid;
        gap: 8px;
        max-height: 318px;
        overflow-y: auto;
    }

    .sd-cal-slot {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 7px;
        min-height: 44px;
        padding: 8px 10px;
        border: 1px solid var(--line);
        border-radius: 10px;
        color: var(--sd-ink);
        background: #fff;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
        transition: .15s ease;
    }

    .sd-cal-slot:hover:not(:disabled):not([aria-pressed="true"]) {
        border-color: var(--yellow);
        background: var(--yellow-soft);
    }

    .sd-cal-slot[aria-pressed="true"] {
        border-color: var(--yellow-strong);
        color: var(--sd-ink);
        background: var(--yellow);
    }

    .sd-cal-slot.is-taken {
        color: var(--subtle);
        background: var(--bg);
        cursor: not-allowed;
    }

    .sd-cal-slot.is-taken span {
        text-decoration: line-through;
    }

    .sd-cal-slot small {
        font-size: 12px;
        font-weight: 700;
    }

    .sd-cal-summary {
        margin: 16px 0 0;
        padding: 12px 14px;
        border-radius: 11px;
        color: var(--sd-ink);
        background: var(--yellow-soft);
        font-size: 14px;
        font-weight: 800;
    }

    .sd-cal-summary:empty {
        display: none;
    }

    .sd-cal-day:focus-visible,
    .sd-cal-nav:focus-visible,
    .sd-cal-slot:focus-visible {
        outline: 3px solid var(--sd-ink);
        outline-offset: 2px;
    }

     
    @media (max-width: 720px) {
        .sd-booking-body {
            grid-template-columns: 1fr;
        }

        .sd-cal-slots {
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            max-height: none;
        }
    }

    @media (max-width: 420px) {
        .sd-booking-card {
            padding-inline: 10px;
        }

        .sd-cal-weekdays,
        .sd-cal-days {
            gap: 4px;
        }

        .sd-cal-times {
            padding: 12px;
        }
    }
</style>

<main class="service-details-page">
    <div class="sd-container">
        <p class="sd-breadcrumb">
            <a href="{{ route('home') }}">الرئيسية</a>
            ‹
            <a href="{{ route('market.index') }}">الخدمات</a>
            ‹ تفاصيل الخدمة
        </p>

        @include('components.form-errors')

        <div class="sd-layout">
            <div class="sd-main">
                <article class="sd-card">
                    <img class="sd-cover" src="{{ $cover }}" alt="{{ $vendorService->service->name }}">

                    <div class="sd-card-content">
                        <span class="sd-category">{{ $categoryName }}</span>

                        <h1 class="sd-title">
                            {{ $vendorService->service->name }}
                        </h1>

                        <p class="sd-description">
                            {{ $vendorService->description
                                ?? $vendorService->service->description
                                ?? 'لا يوجد وصف إضافي لهذه الخدمة.' }}
                        </p>
                    </div>
                </article>

                @if ($canBook)
                    <section class="sd-card sd-card-content sd-booking-card" id="booking">
                        <h2 class="sd-heading">المواعيد المتاحة</h2>
                        <p class="sd-booking-intro">
                            اختر موعدًا مناسبًا وأرسل الطلب للفني. يمكنك دفع كامل قيمة الخدمة بعد موافقته.
                        </p>

                        @if ($hasSlots)
                            <form method="POST"
                                  action="{{ route('booking.store', $vendorService) }}">
                                @csrf


                                <input type="hidden" name="slot" value="" data-slot-value disabled>


                                <div data-slot-calendar hidden>
                                    <div class="sd-booking-body">
                                        <div class="sd-cal">
                                            <div class="sd-cal-head">
                                                <button class="sd-cal-nav"
                                                        type="button"
                                                        data-cal-prev
                                                        aria-label="الشهر السابق">‹</button>

                                                <strong class="sd-cal-title" data-cal-title>
                                                    {{ $calendarMonths[$calendarStart]['label'] }}
                                                </strong>

                                                <button class="sd-cal-nav"
                                                        type="button"
                                                        data-cal-next
                                                        aria-label="الشهر التالي">›</button>
                                            </div>

                                            @foreach ($calendarMonths as $index => $calendarMonth)
                                                <div class="sd-cal-month"
                                                     data-cal-month="{{ $calendarMonth['key'] }}"
                                                     data-cal-label="{{ $calendarMonth['label'] }}"
                                                     @if ($index !== $calendarStart) hidden @endif>
                                                    <div class="sd-cal-weekdays" aria-hidden="true">
                                                        @foreach ($weekdayNames as $weekday)
                                                            <span>{{ $weekday }}</span>
                                                        @endforeach
                                                    </div>

                                                    <div class="sd-cal-days" role="group"
                                                         aria-label="أيام {{ $calendarMonth['label'] }}">
                                                        @foreach ($calendarMonth['cells'] as $cell)
                                                            @if (! $cell)
                                                                <span class="sd-cal-blank" aria-hidden="true"></span>
                                                            @else
                                                                @php
                                                                    $cellKey = $cell->toDateString();
                                                                    $cellFree = $slotsByDate[$cellKey]['free'] ?? 0;
                                                                    $cellDate = $cell->translatedFormat('l j F');
                                                                    $cellLabel = $cellDate . ($cellKey === $todayKey ? ' (اليوم)' : '');
                                                                @endphp

                                                                <button type="button"
                                                                        class="sd-cal-day{{ $cellFree === 0 ? ' is-off' : '' }}{{ $cellKey === $todayKey ? ' is-today' : '' }}"
                                                                        data-cal-day="{{ $cellKey }}"
                                                                        data-cal-long="{{ $cellDate }}"
                                                                        tabindex="-1"
                                                                        @if ($cellFree === 0)
                                                                            aria-disabled="true"
                                                                            aria-label="{{ $cellLabel }}، لا مواعيد متاحة"
                                                                        @else
                                                                            aria-pressed="{{ $cellKey === $firstFreeDate ? 'true' : 'false' }}"
                                                                            aria-label="{{ $cellLabel }}، {{ $cellFree === 1 ? 'موعد واحد متاح' : $cellFree . ' مواعيد متاحة' }}"
                                                                        @endif>
                                                                    <span>{{ $cell->day }}</span>

                                                                    @if ($cellFree > 0)
                                                                        <span class="sd-cal-dot" aria-hidden="true"></span>
                                                                    @endif
                                                                </button>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>

                                        <div class="sd-cal-times">
                                            <p class="sd-cal-times-title" data-cal-times-title>
                                                مواعيد {{ $firstFreeLong }}
                                            </p>

                                            @foreach ($bookableDays as $day)
                                                @if ($day['free'] > 0)
                                                    <div class="sd-cal-slots"
                                                         data-cal-slots="{{ $day['date']->toDateString() }}"
                                                         @if ($day['date']->toDateString() !== $firstFreeDate) hidden @endif>
                                                        @foreach ($day['slots'] as $slot)
                                                            @if ($slot['taken'])
                                                                <button class="sd-cal-slot is-taken"
                                                                        type="button"
                                                                        disabled
                                                                        aria-disabled="true">
                                                                    <span dir="ltr">{{ $slot['start'] }} – {{ $slot['end'] }}</span>
                                                                    <small>محجوز</small>
                                                                </button>
                                                            @else
                                                                <button class="sd-cal-slot"
                                                                        type="button"
                                                                        value="{{ $slot['value'] }}"
                                                                        data-cal-slot
                                                                        data-cal-time="{{ $slot['start'] }} – {{ $slot['end'] }}"
                                                                        aria-pressed="false"
                                                                        aria-label="من {{ $slot['start'] }} إلى {{ $slot['end'] }}">
                                                                    <span dir="ltr">{{ $slot['start'] }} – {{ $slot['end'] }}</span>
                                                                </button>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>

                                    <p class="sd-cal-summary" data-cal-summary aria-live="polite"></p>
                                </div>


                                <noscript>
                                    <p class="sd-day">
                                        <label for="slot-fallback">اختر الموعد</label>
                                    </p>

                                    <select id="slot-fallback" name="slot" required>
                                        <option value="">اختر الموعد</option>

                                        @foreach ($bookableDays as $day)
                                            @if ($day['free'] > 0)
                                                <optgroup label="{{ $day['date']->copy()->locale('ar_JO')->translatedFormat('l، d F') }}">
                                                    @foreach ($day['slots'] as $slot)
                                                        @unless ($slot['taken'])
                                                            <option value="{{ $slot['value'] }}">
                                                                {{ $slot['start'] }} – {{ $slot['end'] }}
                                                            </option>
                                                        @endunless
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                        @endforeach
                                    </select>
                                </noscript>

                                <button class="sd-button" type="submit" data-cal-submit style="margin-top:18px">
                                    إرسال طلب الحجز
                                </button>
                            </form>
                        @else
                            <p class="sd-muted">
                                لا توجد مواعيد متاحة خلال الثلاثين يومًا القادمة.
                            </p>
                        @endif
                    </section>
                @endif

                <section class="sd-card sd-card-content">
                    <h2 class="sd-heading">تقييمات العملاء</h2>

                    @forelse ($reviews as $review)
                        <article class="sd-review">
                            <div class="sd-review-top">
                                <strong>
                                    {{ $review->reviewer->first_name }}
                                    {{ $review->reviewer->last_name }}
                                </strong>

                                <span class="sd-stars">
                                    {{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', 5 - (int) $review->rating) }}
                                </span>
                            </div>

                            @if ($review->comment)
                                <p class="sd-review-comment">{{ $review->comment }}</p>
                            @endif
                        </article>
                    @empty
                        <p class="sd-muted">لا توجد تقييمات لهذه الخدمة حتى الآن.</p>
                    @endforelse

                    @if (method_exists($reviews, 'hasPages') && $reviews->hasPages())
                        <nav class="sd-review-pagination" aria-label="صفحات التقييمات">
                            @if ($reviews->onFirstPage())
                                <span class="sd-page-disabled">السابق</span>
                            @else
                                <a href="{{ $reviews->previousPageUrl() }}">السابق</a>
                            @endif

                            <span>
                                صفحة {{ $reviews->currentPage() }}
                                من {{ $reviews->lastPage() }}
                            </span>

                            @if ($reviews->hasMorePages())
                                <a href="{{ $reviews->nextPageUrl() }}">التالي</a>
                            @else
                                <span class="sd-page-disabled">التالي</span>
                            @endif
                        </nav>
                    @endif
                </section>
            </div>

            <aside class="sd-aside">
                <section class="sd-card sd-aside-card">
                    <p class="sd-price-label">سعر الخدمة</p>
                    <p class="sd-price">
                        {{ number_format($vendorService->price, 2) }} د.أ
                    </p>

                    @guest
                        <a class="sd-button" href="{{ route('login', ['redirect' => url()->current()]) }}">
                            سجّل الدخول للحجز
                        </a>
                    @elseif ($canBook)
                        <a class="sd-button" href="#booking">اختر موعدًا</a>


                        @if ($isCustomer)
                        <form method="POST"
                              action="{{ route('favorites.toggle', $vendorService) }}">
                            @csrf
                            <button class="sd-button sd-button-outline" type="submit">
                                {{ $isFavorite ? '♥ إزالة من المفضلة' : '♡ إضافة للمفضلة' }}
                            </button>
                        </form>
                        @endif
                    @else
                        <p class="sd-muted">الحجز غير متاح لهذا الحساب على هذه الخدمة.</p>
                    @endguest
                </section>


                <section class="sd-card sd-aside-card">
                    <h2 class="sd-heading">مقدّم الخدمة</h2>

                    <div class="sd-vendor">
                        <x-account-picture :account="$vendor" class="sd-avatar" aria-hidden="true" />

                        <div>
                            <p class="sd-vendor-name">
                                {{ $vendor->first_name }} {{ $vendor->last_name }}
                            </p>
                            <div class="sd-muted">
                                📍 {{ $vendor->location ?? 'الأردن' }}
                            </div>
                        </div>
                    </div>

                    <p class="sd-rating">
                        <span class="sd-stars">★</span>
                        {{ $reviewsCount ? number_format($rating, 1) : 'جديد' }}
                        · {{ $reviewsCount }} تقييم
                        @if ($vendor->vendorProfile)
                            · {{ $vendor->vendorProfile->experience_years }} سنوات خبرة
                        @endif
                    </p>

                    <a class="sd-button sd-button-outline"
                       href="{{ route('provider.show', $vendor) }}">
                        عرض ملف الفني
                    </a>
                </section>

            </aside>
        </div>
    </div>
</main>


@if ($canBook && $hasSlots)
<script>
    (function () {
        var calendar = document.querySelector('[data-slot-calendar]');

        if (!calendar) {
            return;
        }

        var form = calendar.closest('form');
        var field = form.querySelector('[data-slot-value]');
        var submit = form.querySelector('[data-cal-submit]');
        var title = calendar.querySelector('[data-cal-title]');
        var prevButton = calendar.querySelector('[data-cal-prev]');
        var nextButton = calendar.querySelector('[data-cal-next]');
        var summary = calendar.querySelector('[data-cal-summary]');
        var timesTitle = calendar.querySelector('[data-cal-times-title]');

        var months = Array.prototype.slice.call(calendar.querySelectorAll('[data-cal-month]'));
        var dayButtons = Array.prototype.slice.call(calendar.querySelectorAll('[data-cal-day]'));
        var slotGroups = Array.prototype.slice.call(calendar.querySelectorAll('[data-cal-slots]'));

        var monthIndex = Math.max(0, months.findIndex(function (month) {
            return !month.hidden;
        }));
        var selectedDay = calendar.querySelector('[data-cal-day][aria-pressed="true"]');


        calendar.hidden = false;
        field.disabled = false;
        submit.disabled = true;


        function shiftDate(date, amount) {
            var parts = date.split('-');
            var moved = new Date(Date.UTC(+parts[0], +parts[1] - 1, +parts[2] + amount));

            return moved.toISOString().slice(0, 10);
        }


        function refreshTabStops() {
            var visible = Array.prototype.slice.call(
                months[monthIndex].querySelectorAll('[data-cal-day]')
            );

            var target = visible.indexOf(selectedDay) > -1 ? selectedDay : null;

            if (!target) {
                target = visible.filter(function (day) {
                    return !day.hasAttribute('aria-disabled');
                })[0] || visible[0];
            }

            dayButtons.forEach(function (day) {
                day.tabIndex = day === target ? 0 : -1;
            });
        }

        function showMonth(index) {
            monthIndex = Math.max(0, Math.min(index, months.length - 1));

            months.forEach(function (month, i) {
                month.hidden = i !== monthIndex;
            });

            title.textContent = months[monthIndex].dataset.calLabel;
            prevButton.disabled = monthIndex === 0;
            nextButton.disabled = monthIndex === months.length - 1;

            refreshTabStops();
        }

        function clearTime() {
            field.value = '';
            submit.disabled = true;

            calendar.querySelectorAll('[data-cal-slot]').forEach(function (slot) {
                slot.setAttribute('aria-pressed', 'false');
            });
        }

        function pickDay(button) {
            if (!button || button.hasAttribute('aria-disabled')) {
                return;
            }

            selectedDay = button;

            dayButtons.forEach(function (day) {
                if (!day.hasAttribute('aria-disabled')) {
                    day.setAttribute('aria-pressed', day === button ? 'true' : 'false');
                }
            });

            slotGroups.forEach(function (group) {
                group.hidden = group.dataset.calSlots !== button.dataset.calDay;
            });

            timesTitle.textContent = 'مواعيد ' + button.dataset.calLong;
            clearTime();
            summary.textContent = button.dataset.calLong + ' · اختر الوقت';
            refreshTabStops();
        }

        function pickTime(button) {
            clearTime();
            button.setAttribute('aria-pressed', 'true');
            field.value = button.value;
            submit.disabled = false;
            summary.textContent = selectedDay.dataset.calLong + ' · ' + button.dataset.calTime;
        }

        calendar.addEventListener('click', function (event) {
            var day = event.target.closest('[data-cal-day]');

            if (day) {
                pickDay(day);
                return;
            }

            var slot = event.target.closest('[data-cal-slot]');

            if (slot) {
                pickTime(slot);
                return;
            }

            if (event.target.closest('[data-cal-prev]')) {
                showMonth(monthIndex - 1);
            }

            if (event.target.closest('[data-cal-next]')) {
                showMonth(monthIndex + 1);
            }
        });


        calendar.addEventListener('keydown', function (event) {
            var day = event.target.closest('[data-cal-day]');

            if (!day) {
                return;
            }

            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                pickDay(day);
                return;
            }

            var steps = { ArrowRight: -1, ArrowLeft: 1, ArrowUp: -7, ArrowDown: 7 };

            if (!(event.key in steps)) {
                return;
            }

            event.preventDefault();

            var target = calendar.querySelector(
                '[data-cal-day="' + shiftDate(day.dataset.calDay, steps[event.key]) + '"]'
            );

            if (!target) {
                return;
            }

            var owner = months.indexOf(target.closest('[data-cal-month]'));

            if (owner !== monthIndex) {
                showMonth(owner);
            }

            dayButtons.forEach(function (button) {
                button.tabIndex = button === target ? 0 : -1;
            });

            target.focus();
        });

        showMonth(monthIndex);

        if (selectedDay) {
            pickDay(selectedDay);
        }
    })();
</script>

@endif
@include('components.footer')
@include('components.mobile-nav-public')
@endsection

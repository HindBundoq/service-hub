<section class="panel">
    <h2>الحجوزات الفورية</h2>
    <div class="instant-booking-list">
    @forelse($bookings as $item)
        <p><a href="{{ route('instant.booking', $item) }}">{{ $item->reference }} · {{ $item->service_name }}</a></p>
    @empty
        <div class="instant-empty-state"><span class="instant-empty-icon" aria-hidden="true">◷</span><p>حجوزاتك الفورية ستظهر هنا بعد قبول أحد عروضك.</p></div>
    @endforelse
    </div>
    {{ $bookings->links('components.pager') }}
</section>

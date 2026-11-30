<header class="instant-hero">
    <div>
        <span class="instant-tag">صلّحها الآن</span>
        <h1>{{ $heading }}</h1>
        @isset($description)<p>{{ $description }}</p>@endisset
    </div>
    @isset($availability)
        <span class="instant-hero-availability {{ $availability ? 'is-available' : 'is-unavailable' }}" data-instant-availability-hero data-available="{{ $availability ? 'true' : 'false' }}">
            <span class="instant-availability-dot" aria-hidden="true"></span>
            <span data-instant-availability-hero-label>{{ $availability ? 'متاح لاستقبال الطلبات' : 'غير متاح حالياً' }}</span>
        </span>
    @endisset
    @isset($badge)<span class="instant-tag {{ $badgeTone ?? 'instant-tag-light' }}">{{ $badge }}</span>@endisset
</header>

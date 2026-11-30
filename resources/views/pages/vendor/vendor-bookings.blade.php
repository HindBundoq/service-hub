@extends('layouts.app')
@section('title', 'طلبات الحجز')
@section('page_id', 'vendor-bookings')
@section('content')
    @include('components.navbar')
    <div class="container layout vendor-workspace">
        @include('components.sidebars.vendor')
        <main class="vendor-workspace-content">
            <div class="dash-title vendor-page-header">
                <div>
                    <span class="small muted">لوحة الفني</span>
                    <h1>طلبات الحجز</h1>
                </div>
            </div>

            @if (session('success'))
                <div class="notice" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="notice" role="alert">{{ $errors->first() }}</div>
            @endif

            <section class="panel">
                <h2>بانتظار ردك</h2>
                <p>عند الموافقة، سيكون لدى العميل 30 دقيقة لإتمام الدفع.</p>

                @forelse ($pendingBookings as $booking)
                    <article class="item-row">
                        <div>
                            <strong>{{ $booking->service_name }}</strong>
                            <p class="muted">
                                <a href="{{ route('users.profile.show', $booking->customer) }}">{{ $booking->customer->first_name }} {{ $booking->customer->last_name }}</a>
                                · {{ \Illuminate\Support\Carbon::parse($booking->booking_date)->format('Y-m-d') }}
                                · <span dir="ltr">{{ substr($booking->start_time, 0, 5) }}–{{ substr($booking->end_time, 0, 5) }}</span>
                            </p>
                            <p>{{ number_format((float) $booking->original_price, 2) }} د.أ</p>
                        </div>
                        <div class="vendor-booking-actions">
                            <form method="POST" action="{{ route('vendor.vendor-bookings.update', $booking) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="confirmed">
                                <button class="btn btn-yellow btn-sm" type="submit">قبول</button>
                            </form>
                            
                            <form method="POST" action="{{ route('vendor.vendor-bookings.update', $booking) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="rejected">
                                <button class="btn btn-outline btn-sm" type="submit">رفض</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="vendor-empty">ما عندك طلبات جديدة بانتظار الرد.</p>
                @endforelse
            </section>
            <section class="panel" id="other-bookings">
                <div class="section-head vendor-booking-filter-head">
                    <h2>حجوزات أخرى</h2>
                    <form method="GET" action="{{ route('vendor.vendor-bookings.index') }}#other-bookings" class="vendor-booking-status-filter">
                        <div class="field">
                            <label for="other-booking-status">حالة الحجز</label>
                            <select id="other-booking-status" name="status">
                                <option value="">كل الحالات</option>
                                @foreach ($statusStyles as $status => [$label])
                                    <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm">تصفية</button>
                    </form>
                </div>
                @forelse ($otherBookings as $booking)
                    <article class="item-row">
                        <div>
                            <strong>{{ $booking->service_name }}</strong>
                            <p class="muted">
                                <a href="{{ route('users.profile.show', $booking->customer) }}">{{ $booking->customer->first_name }} {{ $booking->customer->last_name }}</a>
                                · {{ \Illuminate\Support\Carbon::parse($booking->booking_date)->format('Y-m-d') }}
                                · <span dir="ltr">{{ substr($booking->start_time, 0, 5) }}–{{ substr($booking->end_time, 0, 5) }}</span>
                            </p>
                            @if ($booking->status === \App\Enums\BookingStatus::Confirmed->value && $booking->payment_deadline)
                                <p class="muted">آخر موعد للدفع: {{ \Illuminate\Support\Carbon::parse($booking->payment_deadline)->format('Y-m-d H:i') }}</p>
                            @endif
                            @include('components.booking-completion-actions', ['booking' => $booking])
                            @include('components.booking-cancellation-action', ['booking' => $booking])
                            @if ($booking->status === 'completed' && $booking->completed_at)
                                <a href="{{ route('vendor.reviews') }}" class="btn btn-outline btn-sm">تقييم العميل</a>
                            @endif
                        </div>
                        <x-booking-state :booking="$booking" />
                    </article>
                @empty
                    <p class="vendor-empty">{{ $selectedStatus ? 'ما في حجوزات بهالحالة.' : 'ما في حجوزات أخرى لعرضها.' }}</p>
                @endforelse
            </section>
        </main>
    </div>
    @include('components.footer')
    @include('components.mobile-nav-vendor')
@endsection




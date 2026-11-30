
@extends('layouts.app')

@section('title', 'لوحة الإدارة')
@section('page_id', 'admin-dashboard')

@section('content')
@include('components.navbar')

<div class="container layout">
    @include('components.sidebars.admin')

    <main class="admin-overview">
        <header class="admin-overview-header">
            <h1>إحصائيات المنصة</h1>
            @include('components.admin-period')
        </header>

        
        @php
            $bookingTotals = collect($statusChart['labels'])->combine($statusChart['values']);
            $disputedBookings = $bookingTotals->get(\App\Enums\BookingStatus::Disputed->label(), 0);
        @endphp

        <section class="admin-stat-grid admin-overview-metrics" aria-label="أرقام المنصة">
            <a class="btn btn-outline admin-stat" href="{{ route('admin.bookings.index') }}">
                <span>إجمالي الحجوزات</span>
                <strong>{{ number_format($stats['bookings']) }}</strong>
            </a>
            <a class="btn btn-outline admin-stat" href="{{ route('admin.payments.index') }}">
                <span>حصة المنصة <small class="admin-metric-rate">١٥٪ من المدفوعات</small></span>
                <strong><bdi>{{ number_format($stats['paidAmount'] * 0.15, 2) }}</bdi> د.أ</strong>
            </a>
            <a href="{{ route('admin.admin-applications') }}" @class(['btn btn-outline admin-stat', 'has-pending' => $stats['pendingVendors'] > 0])>
                <span>طلبات الفنيين</span>
                <strong>{{ number_format($stats['pendingVendors']) }}</strong>
            </a>
            <a href="{{ route('admin.refunds.index', ['status' => 'pending']) }}" @class(['btn btn-outline admin-stat', 'has-pending' => $stats['pendingRefunds'] > 0])>
                <span>طلبات الاسترجاع</span>
                <strong>{{ number_format($stats['pendingRefunds']) }}</strong>
            </a>
            <a href="{{ route('admin.bookings.index', ['status' => 'disputed']) }}" @class(['btn btn-outline admin-stat', 'has-pending' => $disputedBookings > 0])>
                <span>الاعتراضات</span>
                <strong>{{ number_format($disputedBookings) }}</strong>
            </a>
            <a class="btn btn-outline admin-stat" href="{{ route('admin.admin.Users') }}">
                <span>المستخدمون</span>
                <strong>{{ number_format($stats['users']) }}</strong>
            </a>
            <a class="btn btn-outline admin-stat" href="{{ route('admin.admin.Users', ['role' => 'vendor']) }}">
                <span>الفنيون</span>
                <strong>{{ number_format($stats['vendors']) }}</strong>
            </a>
        </section>

        
        <h2 class="admin-overview-section-title" id="admin-activity-title">نشاط الحجوزات</h2>
        <section class="admin-chart-grid" aria-labelledby="admin-activity-title">
            <div class="panel">
                <div class="admin-section-heading">
                    <h3>{{ $period ? 'الحجوزات خلال الفترة المختارة' : 'الحجوزات خلال آخر 7 أيام' }}</h3>
                </div>
                <p class="muted">عدد الحجوزات الجديدة يوميًا</p>
                <div class="chart-container">
                    <canvas id="bookingsChart"></canvas>
                </div>
            </div>

            <div class="panel">
                <div class="admin-section-heading">
                    <h3>توزيع حالات الحجوزات</h3>
                </div>
                <p class="muted">عدد الحجوزات حسب الحالة</p>
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </section>

        
        <h2 class="admin-overview-section-title">آخر التحديثات</h2>
        <section class="panel admin-section">
            <div class="admin-section-heading">
                    <h3>أحدث المستخدمين</h3>
                    <a href="{{ route('admin.admin.Users') }}" class="admin-section-link" data-page="users">عرض المستخدمين <span aria-hidden="true">←</span></a>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>الاسم</th>
                            <th>البريد الإلكتروني</th>
                            <th>الدور</th>
                            <th>تاريخ التسجيل</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($latestUsers as $user)
                            <tr>
                                <td>{{ $user->first_name }} {{ $user->last_name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ ['customer' => 'عميل', 'vendor' => 'فني', 'admin' => 'إدارة'][$user->role] ?? 'غير محدد' }}</td>
                                <td>{{ $user->created_at?->format('Y-m-d') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">لا يوجد مستخدمون بعد.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        
        <div class="admin-feed-grid">
            <section class="panel admin-section">
                <div class="admin-section-heading">
                    <h3>أحدث التقييمات</h3>
                    <a href="{{ route('admin.reviews.index') }}" class="admin-section-link">عرض التقييمات <span aria-hidden="true">←</span></a>
                </div>

                @forelse($latestReviews as $review)
                    <div class="admin-feed-item">
                        <div class="admin-feed-top">
                            <strong>
                                {{ $review->reviewer?->first_name ?? 'مستخدم' }}
                                {{ $review->reviewer?->last_name ?? '' }}
                            </strong>
                            <span class="admin-rating">
                                ★ {{ $review->rating }}/5
                            </span>
                        </div>

                        <p>{{ $review->comment ?: 'تقييم بدون تعليق' }}</p>

                        <small class="muted">
                            للمستخدم:
                            {{ $review->reviewedUser?->first_name ?? '—' }}
                            {{ $review->reviewedUser?->last_name ?? '' }}
                            ·
                            {{ $review->created_at?->format('Y-m-d') ?? '—' }}
                        </small>
                    </div>
                @empty
                    <p class="muted">لا توجد تقييمات بعد.</p>
                @endforelse
            </section>

            <section class="panel admin-section">
                <div class="admin-section-heading">
                    <h3>أحدث طلبات الاسترجاع</h3>
                    <a href="{{ route('admin.refunds.index') }}" class="admin-section-link">عرض الاسترجاعات <span aria-hidden="true">←</span></a>
                </div>

                @forelse($latestRefunds as $refund)
                    <div class="admin-feed-item">
                        <div class="admin-feed-top">
                            <strong>طلب {{ $refund->reference }}</strong>
                            <span class="admin-status">
                                {{ $refund->status }}
                            </span>
                        </div>

                        <p>{{ \Illuminate\Support\Str::limit($refund->reason, 90) }}</p>

                        <small class="muted">
                            {{ $refund->customer?->first_name ?? '—' }}
                            {{ $refund->customer?->last_name ?? '' }}
                            · الحجز {{ $refund->booking?->reference }}
                            · {{ $refund->created_at?->format('Y-m-d') ?? '—' }}
                        </small>
                    </div>
                @empty
                    <p class="muted">لا توجد طلبات استرجاع بعد.</p>
                @endforelse
            </section>
        </div>

        
        <section class="panel admin-section">
            <div class="admin-section-heading">
                    <h3>أحدث طلبات انضمام الفنيين</h3>
                    <a href="{{ route('admin.admin-applications') }}" class="admin-section-link">عرض الطلبات <span aria-hidden="true">←</span></a>
                </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>الفني</th>
                            <th>نوع العمل</th>
                            <th>الحالة</th>
                            <th>تاريخ التقديم</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($latestVendorApplications as $application)
                            <tr>
                                <td>
                                    {{ $application->user?->first_name ?? '—' }}
                                    {{ $application->user?->last_name ?? '' }}
                                </td>
                                <td>{{ $application->work_type }}</td>
                                <td>{{ $application->application_status }}</td>
                                <td>
                                    {{ $application->applied_at
                                        ? \Carbon\Carbon::parse($application->applied_at)->format('Y-m-d')
                                        : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4">لا توجد طلبات انضمام بعد.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

@include('components.footer')
@include('components.mobile-nav-admin')

@include('components.booking-charts-script')
@endsection

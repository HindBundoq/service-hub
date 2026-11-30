<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Payment;
use App\Models\RecurringAvailability;
use App\Models\RefundRequest;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Models\VendorProfile;
use App\Models\VendorService;
use App\Models\WalletTransaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class StartupDemoSeeder extends Seeder
{
    private const CUSTOMER_COUNT = 1139;

    private const BOOKING_STATUS_COUNTS = [
        'completed' => 1170,
        'cancelled' => 180,
        'rejected' => 90,
        'refunded' => 90,
        'disputed' => 54,
    ];

    private const ACTIVE_STATUS_COUNTS = [
        'pending' => 54,
        'confirmed' => 54,
        'on_the_way' => 54,
        'in_progress' => 54,
    ];

    private const AMMAN_AREAS = [
        'خلدا', 'الجبيهة', 'تلاع العلي', 'صويلح', 'الجاردنز',
        'عبدون', 'مرج الحمام', 'طبربور', 'الرابية', 'جبل الحسين',
        'دابوق', 'الياسمين', 'البيادر',
    ];

    private const REVIEW_COMMENTS = [
        'الفني وصل بالموعد وشرح لي المشكلة بوضوح.',
        'شغل مرتب وتعامل محترم، أنصح فيه.',
        'الخدمة ممتازة والسعر كان واضح من البداية.',
        'حل المشكلة بسرعة وترك المكان نظيف.',
    ];

    public function run(): void
    {
        if (User::query()->exists() || Booking::withTrashed()->exists()) {
            throw new RuntimeException('StartupDemoSeeder requires an empty users and bookings database; no rows were changed.');
        }

        DB::transaction(function (): void {
            $password = Hash::make('ServiceHub@2026');
            User::factory()->admin()->create([
                'first_name' => 'إدارة',
                'last_name' => 'صلّحها',
                'email' => 'admin@demo.servicehub.example',
                'password' => $password,
                'gender' => 'male',
                'location' => 'عمّان',
            ]);
            $vendors = $this->createVendors($password);
            $customers = $this->createCustomers($password);

            $historicalStatuses = [];
            foreach (self::BOOKING_STATUS_COUNTS as $status => $count) {
                if ($status === BookingStatus::Disputed->value) {
                    continue;
                }
                array_push($historicalStatuses, ...array_fill(0, $count, $status));
            }
            shuffle($historicalStatuses);

            $this->seedHistoricalBookings($historicalStatuses, $customers, $vendors);
            $this->seedDisputedBookings($customers, $vendors);
            $this->seedActiveBookings($customers, $vendors);
        });

        $this->command?->info('حساب الإدارة: admin@demo.servicehub.example');
        $this->command?->info('حسابات التجربة تستخدم كلمة المرور: ServiceHub@2026');
    }

    private function createVendors(string $password): array
    {
        $catalog = [];
        foreach (PresentationSeeder::CATEGORIES as $name => [$slug, , $title, $description, , $minutes]) {
            $category = Category::query()->create([
                'name' => $name,
                'description' => $description,
                'image' => '',
                'is_deleted' => false,
            ]);
            $service = Service::query()->create([
                'category_id' => $category->id,
                'name' => $title,
                'description' => $description,
                'image' => '',
                'approval_status' => 'approved',
                'is_deleted' => false,
                'is_active' => true,
            ]);
            $catalog[] = compact('name', 'slug', 'service', 'description', 'minutes');
        }

        $technicians = JordanianTechnicianNames::all();
        $vendors = [];
        foreach ($technicians as $index => $technician) {
            $item = $catalog[$index % count($catalog)];
            $area = self::AMMAN_AREAS[$index % count(self::AMMAN_AREAS)];
            $vendor = User::factory()->vendor()->create([
                ...$technician,
                'email' => sprintf('vendor.%02d@demo.servicehub.example', $index + 1),
                'password' => $password,
                'location' => $area,
            ]);

            VendorProfile::query()->forceCreate([
                'user_id' => $vendor->id,
                'experience_years' => 3 + ($index % 15),
                'bio' => 'فني '.$item['name'].' بخبرة عملية في صيانة المنازل وخدمة أحياء عمّان.',
                'work_type' => $item['name'],
                'work_permit_path' => 'vendor-permits/demo-placeholder.pdf',
                'permit_expiry_date' => today()->addYear()->toDateString(),
                'application_status' => 'approved',
                'applied_at' => now()->subMonths(1 + ($index % 11)),
            ]);

            $availability = [];
            foreach (range(0, 6) as $weekday) {
                $availability[$weekday] = RecurringAvailability::query()->create([
                    'vendor_id' => $vendor->id,
                    'day_of_week' => $weekday,
                    'start_time' => '08:00:00',
                    'end_time' => '20:00:00',
                    'is_active' => true,
                ])->id;
            }

            $range = $this->priceRange($item['name']);
            $offer = VendorService::query()->create([
                'vendor_id' => $vendor->id,
                'service_id' => $item['service']->id,
                'description' => $item['description'],
                'price' => random_int($range[0] * 100, $range[1] * 100) / 100,
                'duration_minutes' => $item['minutes'],
                'image' => '',
                'status' => 'active',
            ]);
            $vendors[] = compact('vendor', 'offer', 'availability', 'item');
        }

        return $vendors;
    }

    private function createCustomers(string $password): array
    {
        $customers = [];
        for ($index = 1; $index <= self::CUSTOMER_COUNT; $index++) {
            $customers[] = User::factory()->create([
                'email' => sprintf('customer.%04d@demo.servicehub.example', $index),
                'password' => $password,
            ]);
        }

        return $customers;
    }

    private function seedHistoricalBookings(array $statuses, array $customers, array $vendors): void
    {
        $index = 0;
        $pendingRefunds = 0;
        $month = now(Booking::SCHEDULE_TIMEZONE)->startOfMonth()->subMonths(11);
        foreach ($this->monthlyCounts(count($statuses)) as $monthIndex => $count) {
            $monthStart = $month->copy()->addMonths($monthIndex);
            for ($offset = 0; $offset < $count; $offset++) {
                $createdAt = $this->createdAtInMonth($monthStart);
                $status = $statuses[$index++];
                $vendorData = $vendors[random_int(0, count($vendors) - 1)];
                $customer = $customers[random_int(0, count($customers) - 1)];
                $isFinished = in_array($status, [
                    BookingStatus::Completed->value,
                    BookingStatus::Refunded->value,
                ], true);
                $serviceDate = $isFinished
                    ? $createdAt->copy()->addDays(random_int(1, 5))->min(now(Booking::SCHEDULE_TIMEZONE)->subDay())
                    : $createdAt->copy()->addDays(random_int(1, 14));
                $booking = $this->createBooking($customer, $vendorData, $status, $createdAt, $serviceDate);
                $payment = $this->createPayment($booking, $status, $createdAt);

                if ($status === BookingStatus::Cancelled->value && $pendingRefunds < 8) {
                    $this->createCase($booking, $customer, 'exceptional_cancellation', 'pending', $createdAt);
                    $pendingRefunds++;
                } elseif ($status === BookingStatus::Completed->value) {
                    $this->createReview($booking, $createdAt);
                    $this->createCommission($booking, $payment);
                } elseif ($status === BookingStatus::Refunded->value) {
                    $this->createRefundedCase($booking, $customer, $createdAt);
                }
            }
        }
    }

    private function seedDisputedBookings(array $customers, array $vendors): void
    {
        for ($index = 0; $index < self::BOOKING_STATUS_COUNTS[BookingStatus::Disputed->value]; $index++) {
            $caseCreatedAt = now(Booking::SCHEDULE_TIMEZONE)->subDays(random_int(1, 25));
            $serviceDate = $caseCreatedAt->copy()->subDay();
            $createdAt = $serviceDate->copy()->subDays(random_int(2, 6));
            $customer = $customers[random_int(0, count($customers) - 1)];
            $vendorData = $vendors[random_int(0, count($vendors) - 1)];
            $booking = $this->createBooking($customer, $vendorData, BookingStatus::Disputed->value, $createdAt, $serviceDate);
            $this->createPayment($booking, BookingStatus::Disputed->value, $createdAt);
            $this->createCase($booking, $customer, 'objection', 'pending', $caseCreatedAt);
        }
    }

    private function seedActiveBookings(array $customers, array $vendors): void
    {
        foreach (self::ACTIVE_STATUS_COUNTS as $status => $count) {
            for ($index = 0; $index < $count; $index++) {
                $createdAt = now(Booking::SCHEDULE_TIMEZONE)->subDays(random_int(0, 28));
                $serviceDate = in_array($status, [BookingStatus::Pending->value, BookingStatus::Confirmed->value], true)
                    ? now(Booking::SCHEDULE_TIMEZONE)->addDays(random_int(1, 14))
                    : now(Booking::SCHEDULE_TIMEZONE);
                $customer = $customers[random_int(0, count($customers) - 1)];
                $vendorData = $vendors[random_int(0, count($vendors) - 1)];
                $booking = $this->createBooking($customer, $vendorData, $status, $createdAt, $serviceDate);
                $this->createPayment($booking, $status, $createdAt);
            }
        }
    }

    private function createBooking(User $customer, array $vendorData, string $status, Carbon $createdAt, Carbon $serviceDate): Booking
    {
        $startHour = random_int(8, 17);
        $start = sprintf('%02d:00:00', $startHour);
        $end = sprintf('%02d:00:00', $startHour + 1);
        $isFinished = in_array($status, [
            BookingStatus::Completed->value,
            BookingStatus::Refunded->value,
            BookingStatus::Disputed->value,
        ], true);
        $completedAt = $isFinished ? $serviceDate->copy()->setTime($startHour + 1, 0) : null;
        $booking = Booking::factory()->create([
            'customer_id' => $customer->id,
            'vendor_service_id' => $vendorData['offer']->id,
            'availability_id' => $vendorData['availability'][$serviceDate->dayOfWeek],
            'booking_date' => $serviceDate->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'service_name' => $vendorData['item']['service']->name,
            'service_description' => $vendorData['item']['description'],
            'original_price' => $vendorData['offer']->price,
            'status' => $status,
            'approved_at' => in_array($status, [BookingStatus::Pending->value, BookingStatus::Rejected->value], true) ? null : $createdAt,
            'payment_deadline' => $status === BookingStatus::Confirmed->value ? $createdAt->copy()->addMinutes(30) : null,
            'completed_at' => $completedAt,
            'objection_deadline' => $completedAt?->copy()->addHours(24),
            'cancelled_at' => $status === BookingStatus::Cancelled->value ? $createdAt->copy()->addHour() : null,
            'cancelled_by' => $status === BookingStatus::Cancelled->value ? $customer->id : null,
            'created_at' => $createdAt,
            'updated_at' => $completedAt ?? $createdAt,
        ]);
        $booking->forceFill([
            'booking_type' => 'scheduled',
            'agreed_price' => $vendorData['offer']->price,
            'vendor_completed_at' => $completedAt,
            'customer_completed_at' => $status === BookingStatus::Completed->value ? $completedAt : null,
        ])->save();

        return $booking;
    }

    private function createPayment(Booking $booking, string $status, Carbon $createdAt): ?Payment
    {
        $paid = in_array($status, [
            BookingStatus::Completed->value,
            BookingStatus::OnTheWay->value,
            BookingStatus::InProgress->value,
            BookingStatus::Disputed->value,
            BookingStatus::Refunded->value,
        ], true);
        $deposit = $status === BookingStatus::Confirmed->value && random_int(0, 1) === 0;
        if (! $paid && ! $deposit) {
            return null;
        }

        $amount = (float) $booking->original_price;
        $paidAmount = $deposit ? round($amount * 0.3, 3) : $amount;
        $refundedAmount = $status === BookingStatus::Refunded->value ? $paidAmount : 0;

        return Payment::query()->create([
            'booking_id' => $booking->id,
            'amount' => $amount,
            'payment_method' => 'card',
            'status' => $status === BookingStatus::Refunded->value ? 'refunded' : ($deposit ? 'pending' : 'paid'),
            'paid_at' => $deposit ? $createdAt->copy()->addMinutes(5) : $createdAt->copy()->addMinutes(5),
            'paid_amount' => $paidAmount,
            'refunded_amount' => $refundedAmount,
            'refunded_at' => $refundedAmount > 0 ? $createdAt->copy()->addDays(1) : null,
            'created_at' => $createdAt,
        ]);
    }

    private function createCommission(Booking $booking, ?Payment $payment): void
    {
        if (! $payment || (float) $payment->paid_amount <= 0) {
            return;
        }

        WalletTransaction::query()->forceCreate([
            'booking_id' => $booking->id,
            'user_id' => null,
            'account_type' => 'platform',
            'transaction_type' => 'commission',
            'direction' => 'credit',
            'status' => 'posted',
            'amount' => number_format((float) $payment->paid_amount * 0.15, 3, '.', ''),
            'description' => 'عمولة المنصة 15٪ من الدفعة المسجلة.',
            'created_at' => $payment->paid_at,
        ]);
    }

    private function createReview(Booking $booking, Carbon $createdAt): void
    {
        $rating = random_int(1, 100) <= 80 ? 5 : (random_int(1, 100) <= 90 ? 4 : 3);
        Review::query()->forceCreate([
            'booking_id' => $booking->id,
            'reviewer_id' => $booking->customer_id,
            'reviewed_user_id' => $booking->vendorService->vendor_id,
            'rating' => $rating,
            'comment' => self::REVIEW_COMMENTS[random_int(0, count(self::REVIEW_COMMENTS) - 1)],
            'created_at' => $createdAt->copy()->addDays(2),
        ]);
    }

    private function createRefundedCase(Booking $booking, User $customer, Carbon $createdAt): void
    {
        $this->createCase($booking, $customer, 'exceptional_cancellation', 'accepted', $createdAt);
    }

    private function createCase(Booking $booking, User $customer, string $type, string $status, Carbon $createdAt): void
    {
        RefundRequest::query()->forceCreate([
            'booking_id' => $booking->id,
            'submitted_by' => $customer->id,
            'case_type' => $type,
            'reason' => 'طلب مراجعة تجريبي مرتبط بالحجز.',
            'status' => $status,
            'refund_amount' => $status === 'accepted' ? $booking->original_price : null,
            'reviewed_at' => $status === 'pending' ? null : $createdAt->copy()->addDay(),
            'created_at' => $createdAt,
        ]);
    }

    private function priceRange(string $category): array
    {
        return match ($category) {
            'الكهرباء' => [15, 40],
            'الطاقة الشمسية' => [150, 600],
            'الشبكات المنزلية' => [20, 60],
            'السباكة' => [15, 45],
            default => [15, 250],
        };
    }

    private function createdAtInMonth(Carbon $monthStart): Carbon
    {
        $latest = now(Booking::SCHEDULE_TIMEZONE)->subDay();
        $date = $monthStart->copy()->addDays(random_int(0, $monthStart->daysInMonth - 1))
            ->setTime(random_int(8, 19), random_int(0, 59));

        return $date->gt($latest) ? $latest : $date;
    }

    private function monthlyCounts(int $total): array
    {
        $counts = [];
        $weightTotal = 78;
        $runningWeight = 0;
        $previousTotal = 0;

        for ($weight = 1; $weight <= 12; $weight++) {
            $runningWeight += $weight;
            $monthTotal = (int) round($total * $runningWeight / $weightTotal);
            $counts[] = $monthTotal - $previousTotal;
            $previousTotal = $monthTotal;
        }

        return $counts;
    }
}

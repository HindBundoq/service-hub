<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Adds a self-contained demo dataset whose activity timestamps fall within
 * the 30 calendar days ending on the day this seeder is run.
 * Framework tables (sessions, cache, reset tokens and API tokens) are omitted.
 */
class ThirtyDayDemoSeeder extends Seeder
{
    private Carbon $from;
    private Carbon $now;
    private string $runKey;

    public function run(): void
    {
        $this->now = Carbon::now('Asia/Amman');
        $this->from = $this->now->copy()->startOfDay()->subDays(29);
        $this->runKey = $this->now->format('YmdHis');

        DB::transaction(function (): void {
            $accounts = $this->seedAccounts();
            $catalog = $this->seedCatalog($accounts['vendors']);
            $this->seedCustomerActivity($accounts['customers'], $accounts['vendors'], $catalog);
            $this->seedInstantActivity($accounts['customers'], $accounts['vendors'], $catalog);
            $this->seedContactMessages($accounts['customers']);
        });

        $this->command?->info('Thirty-day demo data created from '.$this->from->toDateString().' through '.$this->now->toDateString().'.');
        $this->command?->info('Demo accounts use password: ServiceHub@2026');
    }

    private function seedAccounts(): array
    {
        $password = Hash::make('ServiceHub@2026');
        $admin = $this->user('admin', 1, $password);
        $vendors = [];
        $customers = [];

        foreach (range(1, 5) as $i) {
            $vendor = $this->user('vendor', $i, $password);
            $vendors[] = $vendor;
            DB::table('vendor_profiles')->insert([
                'user_id' => $vendor,
                'experience_years' => 2 + $i,
                'bio' => 'Demo technician profile for residential maintenance services.',
                'work_type' => ['Plumbing', 'Electrical', 'Cooling', 'Appliances', 'Carpentry'][$i - 1],
                'work_permit_path' => 'demo/vendor-permit.pdf',
                'permit_expiry_date' => $this->now->copy()->addYear()->toDateString(),
                'application_status' => 'approved',
                'applied_at' => $this->atDay($i),
                'instant_available' => true,
                'latitude' => 31.95 + ($i * 0.002),
                'longitude' => 35.91 + ($i * 0.002),
                'location_updated_at' => $this->now,
                'last_seen_at' => $this->now,
                'created_at' => $this->atDay($i),
                'updated_at' => $this->now,
            ]);
        }

        foreach (range(1, 12) as $i) {
            $customers[] = $this->user('customer', $i, $password);
        }

        return compact('admin', 'vendors', 'customers');
    }

    private function user(string $role, int $number, string $password): int
    {
        $names = $role === 'vendor'
            ? ['Khaled', 'Samer', 'Yazan', 'Mahmoud', 'Malik']
            : ['Sara', 'Omar', 'Lina', 'Adam', 'Noor', 'Rana', 'Khaled', 'Maha', 'Yazan', 'Dana', 'Hala', 'Tareq'];
        $name = $names[($number - 1) % count($names)];
        $email = $role.'.'.$number.'.'.$this->runKey.'@demo.servicehub.example';

        return DB::table('users')->insertGetId([
            'first_name' => $name,
            'last_name' => $role === 'vendor' ? 'Technician' : 'Customer',
            'email' => $email,
            'password' => $password,
            'phone' => '+96279'.str_pad((string) random_int(1000000, 9999999), 7, '0', STR_PAD_LEFT),
            'location' => ['Khalda', 'Jubeiha', 'Abdoun', 'Dabouq', 'Tabarbour'][$number % 5],
            'gender' => $number % 2 ? 'male' : 'female',
            'role' => $role,
            'status' => 'active',
            'created_at' => $this->atDay($number),
            'updated_at' => $this->now,
        ]);
    }

    private function seedCatalog(array $vendors): array
    {
        $labels = [
            ['Plumbing', 'Kitchen and bathroom leak repair', 30, 25],
            ['Electrical', 'Outlet and lighting repair', 45, 30],
            ['Cooling', 'Air conditioner inspection and service', 60, 40],
            ['Appliances', 'Home appliance diagnosis and repair', 60, 35],
            ['Carpentry', 'Door and cabinet adjustment', 75, 45],
        ];
        $offers = [];

        foreach ($labels as $i => [$name, $description, $minutes, $price]) {
            $createdAt = $this->atDay($i + 1);
            $category = DB::table('categories')->insertGetId([
                'name' => $name,
                'description' => $description,
                'image' => 'assets/demo/directory/category-maintenance.jpg',
                'is_deleted' => false,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            $service = DB::table('services')->insertGetId([
                'category_id' => $category,
                'name' => $name.' repair',
                'description' => $description,
                'image' => 'assets/demo/directory/hero-repair.jpg',
                'approval_status' => 'approved',
                'is_deleted' => false,
                'is_active' => true,
                'supports_instant' => true,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            foreach ($vendors as $v => $vendorId) {
                $day = (($i + $v) % 7);
                $availability = DB::table('recurring_availability')->insertGetId([
                    'vendor_id' => $vendorId,
                    'day_of_week' => (string) $day,
                    'start_time' => '08:00:00',
                    'end_time' => '20:00:00',
                    'is_active' => true,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
                $offer = DB::table('vendor_services')->insertGetId([
                    'vendor_id' => $vendorId,
                    'service_id' => $service,
                    'description' => $description,
                    'price' => $price + ($v * 2),
                    'image' => '',
                    'status' => 'active',
                    'duration_minutes' => $minutes,
                    'instant_enabled' => true,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
                $offers[] = ['id' => $offer, 'vendor' => $vendorId, 'service' => $service, 'availability' => $availability, 'name' => $name.' repair', 'description' => $description, 'price' => $price + ($v * 2), 'minutes' => $minutes];
            }

            $project = DB::table('portfolio_projects')->insertGetId([
                'vendor_id' => $vendors[$i],
                'name' => $name.' home repair project',
                'description' => $description,
                'completion_date' => $createdAt->toDateString(),
                'project_url' => null,
                'project_price' => $price * 2,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            $portfolioPath = 'demo/thirty-day/'.$this->runKey.'-portfolio-'.$project.'.jpg';
            Storage::disk('public')->put($portfolioPath, file_get_contents(public_path('assets/demo/portfolio/plumbing.jpg')));
            DB::table('images')->insert([
                'project_id' => $project, 'kind' => 'portfolio', 'path' => $portfolioPath,
                'is_active' => true, 'created_at' => $createdAt,
            ]);
        }

        return $offers;
    }

    private function seedCustomerActivity(array $customers, array $vendors, array $offers): void
    {
        $statuses = ['completed', 'completed', 'confirmed', 'pending', 'cancelled', 'rejected', 'refunded', 'disputed', 'on_the_way', 'in_progress'];

        foreach (range(0, 59) as $i) {
            $offer = $offers[$i % count($offers)];
            $customer = $customers[$i % count($customers)];
            $createdAt = $this->atDay(random_int(0, 29));
            $status = $statuses[$i % count($statuses)];
            $day = in_array($status, ['completed', 'cancelled', 'refunded', 'disputed'], true)
                ? $createdAt->copy()->subDays(random_int(0, 6))
                : (in_array($status, ['on_the_way', 'in_progress'], true)
                    ? $this->now->copy()
                    : $this->now->copy()->addDays(random_int(1, 10)));
            $start = $day->copy()->setTime(9 + ($i % 8), 0);
            $completedAt = in_array($status, ['completed', 'refunded', 'disputed'], true) ? $start->copy()->addMinutes($offer['minutes']) : null;
            $booking = DB::table('bookings')->insertGetId([
                'customer_id' => $customer, 'vendor_service_id' => $offer['id'], 'availability_id' => $offer['availability'],
                'booking_date' => $day->toDateString(), 'start_time' => $start->format('H:i:s'),
                'end_time' => $start->copy()->addMinutes($offer['minutes'])->format('H:i:s'),
                'service_name' => $offer['name'], 'service_description' => $offer['description'],
                'original_price' => $offer['price'], 'agreed_price' => $offer['price'], 'booking_type' => 'scheduled',
                'status' => $status, 'approved_at' => in_array($status, ['confirmed', 'on_the_way', 'in_progress', 'completed', 'refunded', 'disputed'], true) ? $createdAt : null,
                'payment_deadline' => $status === 'confirmed' ? $createdAt->copy()->addMinutes(30) : null,
                'completed_at' => $completedAt, 'vendor_completed_at' => $completedAt, 'customer_completed_at' => $status === 'completed' ? $completedAt : null,
                'objection_deadline' => $completedAt?->copy()->addHours(24),
                'cancelled_at' => $status === 'cancelled' ? $createdAt->copy()->addHours(2) : null,
                'cancelled_by' => $status === 'cancelled' ? $customer : null,
                'completion_description' => $completedAt ? 'Demo maintenance work completed successfully.' : null,
                'created_at' => $createdAt, 'updated_at' => $createdAt,
            ]);

            $paid = in_array($status, ['completed', 'refunded', 'disputed', 'in_progress', 'on_the_way'], true);
            if ($paid) {
                DB::table('payments')->insert([
                    'booking_id' => $booking, 'amount' => $offer['price'], 'payment_method' => 'card',
                    'status' => $status === 'refunded' ? 'refunded' : 'paid', 'paid_at' => $createdAt->copy()->addMinutes(5),
                    'paid_amount' => $offer['price'], 'refunded_amount' => $status === 'refunded' ? $offer['price'] : 0,
                    'refunded_at' => $status === 'refunded' ? $createdAt->copy()->addDay() : null, 'created_at' => $createdAt,
                ]);
                DB::table('wallet_transactions')->insert([
                    'user_id' => null, 'booking_id' => $booking, 'transaction_type' => 'commission',
                    'amount' => round($offer['price'] * 0.15, 3), 'description' => 'Demo platform commission',
                    'account_type' => 'platform', 'direction' => 'credit', 'status' => 'posted',
                    'idempotency_key' => 'demo-'.$this->runKey.'-commission-'.$booking, 'created_at' => $createdAt->copy()->addMinutes(5),
                ]);
            }
            if ($status === 'completed') {
                DB::table('reviews')->insert([
                    'booking_id' => $booking, 'reviewer_id' => $customer, 'reviewed_user_id' => $offer['vendor'],
                    'rating' => 4 + ($i % 2), 'comment' => 'Clear communication and a good quality repair.',
                    'is_active' => true, 'created_at' => $completedAt->copy()->addHours(2),
                ]);
            }
            if (in_array($status, ['refunded', 'disputed'], true)) {
                $case = DB::table('refund_requests')->insertGetId([
                    'booking_id' => $booking, 'submitted_by' => $customer, 'case_type' => $status === 'disputed' ? 'objection' : 'exceptional_cancellation',
                    'reason' => 'Demo review request for this booking.', 'status' => $status === 'disputed' ? 'pending' : 'accepted',
                    'refund_amount' => $status === 'refunded' ? $offer['price'] : null,
                    'approved_service_amount' => $status === 'refunded' ? 0 : null,
                    'reviewed_at' => $status === 'refunded' ? $createdAt->copy()->addDay() : null,
                    'created_at' => $createdAt,
                ]);
                if ($status === 'refunded') {
                    DB::table('wallet_transactions')->insert([
                        'user_id' => $customer, 'booking_id' => $booking, 'refund_request_id' => $case,
                        'transaction_type' => 'refund', 'amount' => $offer['price'], 'description' => 'Demo customer refund',
                        'account_type' => 'customer', 'direction' => 'credit', 'status' => 'posted',
                        'idempotency_key' => 'demo-'.$this->runKey.'-refund-'.$booking, 'created_at' => $createdAt->copy()->addDay(),
                    ]);
                }
            }

            DB::table('booking_events')->insert([
                'booking_id' => $booking, 'performed_by' => $offer['vendor'], 'event_type' => 'status_change',
                'status_type' => 'operational', 'new_status' => $status, 'created_at' => $createdAt,
            ]);
            DB::table('notifications')->insert([
                'user_id' => $customer, 'title' => 'Booking update', 'message' => 'Your '.$offer['name'].' booking is '.$status.'.',
                'type' => 'booking', 'is_read' => $i % 3 === 0, 'booking_id' => $booking,
                'created_at' => $createdAt,
            ]);
            DB::table('favorites')->insertOrIgnore([
                'customer_id' => $customer, 'vendor_service_id' => $offer['id'], 'created_at' => $createdAt,
            ]);
        }
    }

    private function seedInstantActivity(array $customers, array $vendors, array $offers): void
    {
        foreach (range(0, 19) as $i) {
            $offer = $offers[$i % count($offers)];
            $customer = $customers[($i + 3) % count($customers)];
            $createdAt = $this->atDay(random_int(0, 29));
            $assigned = $i % 3 === 0;
            $request = DB::table('instant_requests')->insertGetId([
                'customer_id' => $customer, 'service_id' => $offer['service'],
                'description' => 'Demo instant repair request: '.$offer['description'], 'address' => 'Amman, Jordan',
                'latitude' => 31.95, 'longitude' => 35.91, 'status' => $assigned ? 'assigned' : 'expired',
                'expires_at' => $createdAt->copy()->addMinutes(15), 'created_at' => $createdAt, 'updated_at' => $createdAt,
            ]);
            $problemPath = 'demo/thirty-day/'.$this->runKey.'-problem-'.$request.'.jpg';
            Storage::disk('public')->put($problemPath, file_get_contents(public_path('assets/demo/portfolio/plumbing.jpg')));
            DB::table('images')->insert([
                'instant_request_id' => $request, 'uploaded_by' => $customer, 'kind' => 'problem',
                'path' => $problemPath, 'is_active' => true, 'created_at' => $createdAt,
            ]);
            $winner = null;
            foreach (range(0, 2) as $j) {
                $candidate = $offers[($i + ($j * 5)) % count($offers)];
                $isWinner = $assigned && $j === 0;
                $id = DB::table('instant_offers')->insertGetId([
                    'instant_request_id' => $request, 'vendor_service_id' => $candidate['id'],
                    'offered_price' => $candidate['price'], 'arrival_minutes' => 15 + ($j * 5),
                    'duration_minutes' => $candidate['minutes'], 'status' => $isWinner ? 'accepted' : ($assigned ? 'invalidated' : 'expired'),
                    'created_at' => $createdAt->copy()->addMinutes($j + 1), 'updated_at' => $createdAt->copy()->addMinutes($j + 1),
                ]);
                if ($isWinner) $winner = [$id, $candidate];
                DB::table('notifications')->insert([
                    'user_id' => $customer, 'title' => 'New instant service offer',
                    'message' => $isWinner ? 'An offer was accepted. Continue your instant booking.' : 'A technician sent an offer for your instant request.',
                    'type' => 'booking', 'is_read' => $isWinner, 'instant_request_id' => $request,
                    'created_at' => $createdAt->copy()->addMinutes($j + 1),
                ]);
            }
            if ($winner) {
                [$instantOffer, $candidate] = $winner;
                $start = $createdAt->copy()->addMinutes(15);
                $booking = DB::table('bookings')->insertGetId([
                    'customer_id' => $customer, 'vendor_service_id' => $candidate['id'], 'availability_id' => null,
                    'booking_date' => $start->toDateString(), 'start_time' => $start->format('H:i:s'),
                    'end_time' => $start->copy()->addMinutes($candidate['minutes'])->format('H:i:s'),
                    'service_name' => $candidate['name'], 'service_description' => $offer['description'],
                    'original_price' => $candidate['price'], 'agreed_price' => $candidate['price'],
                    'booking_type' => 'instant', 'instant_offer_id' => $instantOffer, 'status' => 'confirmed',
                    'expected_arrival_at' => $start, 'settlement_status' => 'pending',
                    'approved_at' => $createdAt, 'payment_deadline' => $createdAt->copy()->addMinutes(30),
                    'created_at' => $createdAt, 'updated_at' => $createdAt,
                ]);
                DB::table('booking_events')->insert([
                    'booking_id' => $booking, 'performed_by' => $customer, 'event_type' => 'status_change',
                    'status_type' => 'operational', 'new_status' => 'confirmed', 'created_at' => $createdAt,
                ]);
                DB::table('notifications')->insert([
                    'user_id' => $customer, 'title' => 'Instant booking accepted',
                    'message' => 'Your instant booking is ready to continue.', 'type' => 'booking',
                    'is_read' => false, 'booking_id' => $booking, 'instant_request_id' => $request, 'created_at' => $createdAt,
                ]);
            }
        }
    }

    private function seedContactMessages(array $customers): void
    {
        foreach (range(0, 9) as $i) {
            $createdAt = $this->atDay($i * 3);
            DB::table('contact_messages')->insert([
                'sender_id' => $customers[$i % count($customers)], 'subject' => 'Demo support request '.($i + 1),
                'message' => 'Demo customer question about booking and home maintenance services.',
                'status' => $i % 2 ? 'pending' : 'reviewed', 'reviewed_at' => $i % 2 ? null : $createdAt->copy()->addDay(),
                'created_at' => $createdAt,
            ]);
        }
    }

    private function atDay(int $daysAgo): Carbon
    {
        $day = $this->now->copy()->startOfDay()->subDays(min(29, max(0, $daysAgo)));
        $latest = $this->now->copy();

        return $day->addSeconds(random_int(0, max(0, $latest->diffInSeconds($day))));
    }
}

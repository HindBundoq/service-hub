<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpireUnpaidBookingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_expired_unpaid_confirmed_scheduled_bookings_are_cancelled(): void
    {
        $confirmed = [
            'booking_type' => 'scheduled',
            'status' => BookingStatus::Confirmed->value,
            'approved_at' => now()->subHour(),
            'payment_deadline' => now()->subMinute(),
        ];

        $expired = Booking::factory()->pending()->create($confirmed);
        $paid = Booking::factory()->pending()->paid()->create($confirmed);
        $future = Booking::factory()->pending()->create(array_replace($confirmed, [
            'payment_deadline' => now()->addMinute(),
        ]));
        $noDeadline = Booking::factory()->pending()->create(array_replace($confirmed, [
            'payment_deadline' => null,
        ]));
        $instant = Booking::factory()->pending()->create(array_replace($confirmed, [
            'booking_type' => 'instant',
        ]));
        $pending = Booking::factory()->pending()->create(array_replace($confirmed, [
            'status' => BookingStatus::Pending->value,
        ]));

        $this->artisan('bookings:expire-unpaid')->assertSuccessful();
        $this->assertSame(BookingStatus::Cancelled->value, $expired->fresh()->status);
        foreach ([$paid, $future, $noDeadline, $instant] as $booking) {
            $this->assertSame(BookingStatus::Confirmed->value, $booking->fresh()->status);
        }
        $this->assertSame(BookingStatus::Pending->value, $pending->fresh()->status);
    }
}

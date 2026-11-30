<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use PHPUnit\Framework\TestCase;

class BookingStatusTest extends TestCase
{
    public function test_booking_statuses_have_one_arabic_label_and_color_token(): void
    {
        $this->assertSame([
            'pending',
            'confirmed',
            'on_the_way',
            'in_progress',
            'completed',
            'cancelled',
            'rejected',
            'refunded',
            'disputed',
        ], BookingStatus::values());

        foreach (BookingStatus::cases() as $status) {
            $this->assertNotSame('', $status->label());
            $this->assertStringStartsWith('var(--booking-status-', $status->colorToken());
        }
    }

    public function test_payment_state_is_derived_separately_from_booking_status(): void
    {
        $booking = new Booking(['status' => BookingStatus::Confirmed->value, 'original_price' => '100.000']);
        $booking->setRelation('payment', new Payment([
            'amount' => '100.000',
            'paid_amount' => '25.000',
            'status' => 'pending',
        ]));

        $this->assertSame('deposit_paid', $booking->payment_state);
        $this->assertSame('مؤكد', $booking->status_label);
    }

    public function test_payment_state_handles_unpaid_and_refunded_payments(): void
    {
        $booking = new Booking(['status' => BookingStatus::Pending->value, 'original_price' => '100.000']);
        $booking->setRelation('payment', null);
        $this->assertSame('unpaid', $booking->payment_state);

        $booking->setRelation('payment', new Payment([
            'amount' => '100.000',
            'paid_amount' => '100.000',
            'status' => 'refunded',
        ]));
        $this->assertSame('refunded', $booking->payment_state);
    }
}

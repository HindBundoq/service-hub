<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Models\VendorProfile;
use App\Models\VendorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ServiceBookingCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_page_renders_the_calendar_picker_and_the_same_slot_value_still_books(): void
    {
        $vendor = VendorProfile::factory()->create()->user;
        $offer = VendorService::factory()->for($vendor, 'vendor')->create([
            'price' => 40,
            'duration_minutes' => 60,
        ]);
        $customer = User::factory()->create();

        $tomorrow = Carbon::tomorrow(Booking::SCHEDULE_TIMEZONE);
        $window = $vendor->recurringAvailabilities()->create([
            'day_of_week' => $tomorrow->dayOfWeek,
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
        ]);

        $slot = $tomorrow->toDateString() . '|09:00|' . $window->id;

        $this->actingAs($customer)->get(route('market.show', $offer))->assertOk()
            ->assertSee('data-slot-calendar', false)
            ->assertSee('data-cal-day="' . $tomorrow->toDateString() . '"', false)
            ->assertSee('data-cal-prev', false)
            ->assertSee('<noscript>', false)
            ->assertSee('value="' . $slot . '"', false);

        $this->post(route('booking.store', $offer), ['slot' => $slot])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('customer.bookings'));

        $this->assertDatabaseHas('bookings', [
            'customer_id' => $customer->id,
            'vendor_service_id' => $offer->id,
            'availability_id' => $window->id,
            'booking_date' => $tomorrow->toDateString(),
            'start_time' => '09:00:00',
        ]);
    }

    public function test_service_page_keeps_the_empty_state_when_the_vendor_has_no_slots(): void
    {
        $vendor = VendorProfile::factory()->create()->user;
        $offer = VendorService::factory()->for($vendor, 'vendor')->create(['price' => 40]);

        $this->actingAs(User::factory()->create())
            ->get(route('market.show', $offer))->assertOk()
            ->assertSee('لا توجد مواعيد متاحة خلال الثلاثين يومًا القادمة.')
            ->assertDontSee('data-slot-calendar', false);
    }
}

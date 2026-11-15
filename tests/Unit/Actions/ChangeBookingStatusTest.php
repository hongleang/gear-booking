<?php

namespace Tests\Unit\Actions;

use App\Actions\ChangeBookingStatus;
use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ChangeBookingStatusTest extends TestCase
{
    use RefreshDatabase;

    public function testItMovesABookingToAnAllowedStatus(): void
    {
        $booking = Booking::factory()->status(BookingStatus::Pending)->create();

        app(ChangeBookingStatus::class)->handle($booking, BookingStatus::Confirmed);

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function testItRejectsADisallowedTransitionAndLeavesTheStatusUnchanged(): void
    {
        $booking = Booking::factory()->status(BookingStatus::Active)->create();

        try {
            app(ChangeBookingStatus::class)->handle($booking, BookingStatus::Cancelled);
            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(BookingStatus::Active, $booking->fresh()->status);
    }
}

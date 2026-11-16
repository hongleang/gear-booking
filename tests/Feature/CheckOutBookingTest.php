<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\InspectionType;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsInspections;
use Tests\TestCase;

class CheckOutBookingTest extends TestCase
{
    use BuildsInspections;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(InspectionPhoto::DISK);
    }

    public function testStaffCanCheckOutAConfirmedBookingOnItsStartDate(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed);
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking, [
                0 => ['condition' => 'minor_damage', 'notes' => 'Scratch on the lens hood.'],
            ]))
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $booking->refresh();

        $this->assertSame(BookingStatus::CheckedOut, $booking->status);
        $this->assertNotNull($booking->checked_out_at);
        $this->assertSame(2, Inspection::where('type', InspectionType::Checkout)->count());

        $inspection = Inspection::where('booking_item_id', $booking->items[0]->id)->sole();

        $this->assertSame('minor_damage', $inspection->condition->value);
        $this->assertSame('Scratch on the lens hood.', $inspection->notes);
        $this->assertTrue($inspection->performer->is($staff));
        $this->assertNotNull($inspection->performed_at);
    }

    public function testPhotosAreStoredPrivatelyUnderRandomNames(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 1);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking, [
                0 => ['photos' => [
                    UploadedFile::fake()->image('front.jpg'),
                    UploadedFile::fake()->image('back.png'),
                    UploadedFile::fake()->image('side.webp'),
                ]],
            ]))
            ->assertSessionHasNoErrors();

        $paths = InspectionPhoto::pluck('path');

        $this->assertCount(3, $paths);

        foreach ($paths as $path) {
            Storage::disk(InspectionPhoto::DISK)->assertExists($path);
            $this->assertStringStartsWith('inspections/', $path);
            $this->assertStringNotContainsString('front', $path);
            $this->assertStringNotContainsString('back', $path);
            $this->assertStringNotContainsString('side', $path);
        }
    }

    public function testEveryItemNeedsAnInspection(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 2);
        $payload = $this->inspectionPayload($booking);
        array_pop($payload['inspections']);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.check-out', $booking), $payload)
            ->assertSessionHasErrors('inspections');

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame(0, Inspection::count());
    }

    public function testItemsFromAnotherBookingAreRejected(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 1);
        $other = $this->bookingWithItems(BookingStatus::Confirmed, 1);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking, [
                0 => ['booking_item_id' => $other->items[0]->id],
            ]))
            ->assertSessionHasErrors('inspections.0.booking_item_id');
    }

    public function testConditionAndPhotosAreValidated(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 1);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking, [
                0 => ['condition' => 'broken', 'photos' => []],
            ]))
            ->assertSessionHasErrors(['inspections.0.condition', 'inspections.0.photos']);

        $this->assertSame(0, Inspection::count());
    }

    public function testAtMostSixPhotosPerItem(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 1);
        $photos = array_map(fn (int $i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 7));

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking, [0 => ['photos' => $photos]]))
            ->assertSessionHasErrors('inspections.0.photos');
    }

    public function testNonImageFilesAreRejected(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 1);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking, [
                0 => ['photos' => [UploadedFile::fake()->create('report.pdf', 100, 'application/pdf')]],
            ]))
            ->assertSessionHasErrors('inspections.0.photos.0');

        $this->assertSame([], Storage::disk(InspectionPhoto::DISK)->allFiles());
    }

    public function testImagesInOtherFormatsAreRejected(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 1);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking, [
                0 => ['photos' => [UploadedFile::fake()->image('scan.gif')]],
            ]))
            ->assertSessionHasErrors('inspections.0.photos.0');
    }

    public function testOversizePhotosAreRejected(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 1);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking, [
                0 => ['photos' => [UploadedFile::fake()->image('huge.jpg')->size(5121)]],
            ]))
            ->assertSessionHasErrors('inspections.0.photos.0');

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking, [
                0 => ['photos' => [UploadedFile::fake()->image('ok.jpg')->size(5120)]],
            ]))
            ->assertSessionHasNoErrors();
    }

    public function testCheckOutBeforeTheStartDateIsRejected(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 1, startsInDays: 1);

        $this->actingAs(User::factory()->create())
            ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking))
            ->assertSessionHasErrors('status');

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame([], Storage::disk(InspectionPhoto::DISK)->allFiles());
    }

    public function testOnlyConfirmedBookingsCanBeCheckedOut(): void
    {
        foreach ([BookingStatus::Pending, BookingStatus::CheckedOut, BookingStatus::Returned] as $status) {
            $booking = $this->bookingWithItems($status, 1);

            $this->actingAs(User::factory()->create())
                ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking))
                ->assertSessionHasErrors('status');

            $this->assertSame($status, $booking->fresh()->status);
        }

        $this->assertSame(0, Inspection::count());
        $this->assertSame([], Storage::disk(InspectionPhoto::DISK)->allFiles());
    }

    public function testABookingCannotBeCheckedOutTwice(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 1);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking))
            ->assertSessionHasNoErrors();

        $this->actingAs($user)->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking))
            ->assertSessionHasErrors('status');

        $this->assertSame(1, Inspection::count());
    }

    public function testCancelledBookingsAreRefused(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Cancelled, 1);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking))
            ->assertSessionHasErrors('status');
    }

    public function testGuestsCannotCheckOut(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 1);

        $this->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking))
            ->assertRedirect(route('login'));

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function testUnverifiedUsersCannotCheckOut(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::Confirmed, 1);

        $this->actingAs(User::factory()->unverified()->create())
            ->post(route('bookings.check-out', $booking), $this->inspectionPayload($booking))
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }
}

<?php

namespace Tests\Unit\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Equipment;
use App\Services\BookingAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private BookingAvailability $availability;

    private Equipment $equipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->availability = new BookingAvailability;
        $this->equipment = Equipment::factory()->create();
    }

    private function book(Equipment $equipment, string $start, string $end, BookingStatus $status = BookingStatus::Confirmed): Booking
    {
        $booking = Booking::factory()->status($status)->create([
            'start_date' => $start,
            'end_date' => $end,
        ]);

        BookingItem::factory()->forEquipment($equipment)->create(['booking_id' => $booking->id]);

        return $booking;
    }

    private function isAvailable(string $start, string $end, ?int $ignoreBookingId = null): bool
    {
        return $this->availability->isAvailable(
            $this->equipment,
            CarbonImmutable::parse($start),
            CarbonImmutable::parse($end),
            $ignoreBookingId,
        );
    }

    /**
     * An existing booking runs 10–14 November inclusive.
     *
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function rangesAgainstTenToFourteen(): array
    {
        return [
            'exact overlap' => ['2026-11-10', '2026-11-14', false],
            'partial overlap at the start' => ['2026-11-08', '2026-11-10', false],
            'partial overlap at the end' => ['2026-11-14', '2026-11-16', false],
            'fully contained' => ['2026-11-11', '2026-11-13', false],
            'fully containing' => ['2026-11-09', '2026-11-15', false],
            'single day inside' => ['2026-11-12', '2026-11-12', false],
            'adjacent, ending the day before' => ['2026-11-05', '2026-11-09', true],
            'adjacent, starting the day after' => ['2026-11-15', '2026-11-18', true],
            'well before' => ['2026-10-01', '2026-10-05', true],
        ];
    }

    #[DataProvider('rangesAgainstTenToFourteen')]
    public function testOverlapRule(string $start, string $end, bool $expected): void
    {
        $this->book($this->equipment, '2026-11-10', '2026-11-14');

        $this->assertSame($expected, $this->isAvailable($start, $end));
    }

    public function testSameDayBookingsOnTheSameDayOverlap(): void
    {
        $this->book($this->equipment, '2026-11-20', '2026-11-20');

        $this->assertFalse($this->isAvailable('2026-11-20', '2026-11-20'));
        $this->assertTrue($this->isAvailable('2026-11-21', '2026-11-21'));
        $this->assertTrue($this->isAvailable('2026-11-19', '2026-11-19'));
    }

    public function testCancelledBookingsDoNotBlock(): void
    {
        $this->book($this->equipment, '2026-11-10', '2026-11-14', BookingStatus::Cancelled);

        $this->assertTrue($this->isAvailable('2026-11-10', '2026-11-14'));
    }

    /**
     * @return array<string, array{0: BookingStatus}>
     */
    public static function occupyingStatuses(): array
    {
        return [
            'pending' => [BookingStatus::Pending],
            'confirmed' => [BookingStatus::Confirmed],
            'checked out' => [BookingStatus::CheckedOut],
            'returned' => [BookingStatus::Returned],
        ];
    }

    #[DataProvider('occupyingStatuses')]
    public function testEveryNonCancelledStatusBlocks(BookingStatus $status): void
    {
        $this->book($this->equipment, '2026-11-10', '2026-11-14', $status);

        $this->assertFalse($this->isAvailable('2026-11-12', '2026-11-12'));
    }

    public function testBookingsForOtherEquipmentDoNotBlock(): void
    {
        $this->book(Equipment::factory()->create(), '2026-11-10', '2026-11-14');

        $this->assertTrue($this->isAvailable('2026-11-10', '2026-11-14'));
    }

    public function testABookingCanBeIgnoredSoItDoesNotConflictWithItself(): void
    {
        $booking = $this->book($this->equipment, '2026-11-10', '2026-11-14');

        $this->assertFalse($this->isAvailable('2026-11-12', '2026-11-16'));
        $this->assertTrue($this->isAvailable('2026-11-12', '2026-11-16', $booking->id));
    }

    public function testIgnoringOneBookingStillRespectsOthers(): void
    {
        $own = $this->book($this->equipment, '2026-11-10', '2026-11-14');
        $this->book($this->equipment, '2026-11-15', '2026-11-18');

        $this->assertFalse($this->isAvailable('2026-11-12', '2026-11-16', $own->id));
    }

    public function testUnavailableEquipmentIdsChecksManyItemsAtOnce(): void
    {
        $free = Equipment::factory()->create();
        $this->book($this->equipment, '2026-11-10', '2026-11-14');

        $unavailable = $this->availability->unavailableEquipmentIds(
            [$this->equipment->id, $free->id],
            CarbonImmutable::parse('2026-11-12'),
            CarbonImmutable::parse('2026-11-13'),
        );

        $this->assertSame([$this->equipment->id], $unavailable);
    }
}

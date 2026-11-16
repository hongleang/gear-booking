<?php

namespace Tests\Unit\Services;

use App\Enums\BookingStatus;
use App\Services\BookingStatusTransitions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BookingStatusTransitionsTest extends TestCase
{
    /**
     * @return array<string, array{0: BookingStatus, 1: BookingStatus}>
     */
    public static function allowedTransitions(): array
    {
        return [
            'pending to confirmed' => [BookingStatus::Pending, BookingStatus::Confirmed],
            'pending to cancelled' => [BookingStatus::Pending, BookingStatus::Cancelled],
            'confirmed to checked out' => [BookingStatus::Confirmed, BookingStatus::CheckedOut],
            'confirmed to cancelled' => [BookingStatus::Confirmed, BookingStatus::Cancelled],
            'checked out to returned' => [BookingStatus::CheckedOut, BookingStatus::Returned],
        ];
    }

    #[DataProvider('allowedTransitions')]
    public function testAllowedTransitions(BookingStatus $from, BookingStatus $to): void
    {
        $this->assertTrue((new BookingStatusTransitions)->canTransition($from, $to));
    }

    /**
     * @return array<string, array{0: BookingStatus, 1: BookingStatus}>
     */
    public static function rejectedTransitions(): array
    {
        return [
            'cancel a checked-out booking' => [BookingStatus::CheckedOut, BookingStatus::Cancelled],
            'cancel a returned booking' => [BookingStatus::Returned, BookingStatus::Cancelled],
            'skip from pending to checked out' => [BookingStatus::Pending, BookingStatus::CheckedOut],
            'skip from pending to returned' => [BookingStatus::Pending, BookingStatus::Returned],
            'go backwards from confirmed to pending' => [BookingStatus::Confirmed, BookingStatus::Pending],
            'go backwards from checked out to confirmed' => [BookingStatus::CheckedOut, BookingStatus::Confirmed],
            'reopen a returned booking' => [BookingStatus::Returned, BookingStatus::CheckedOut],
            'reopen a cancelled booking' => [BookingStatus::Cancelled, BookingStatus::Pending],
            'stay in the same status' => [BookingStatus::Confirmed, BookingStatus::Confirmed],
        ];
    }

    #[DataProvider('rejectedTransitions')]
    public function testRejectedTransitions(BookingStatus $from, BookingStatus $to): void
    {
        $this->assertFalse((new BookingStatusTransitions)->canTransition($from, $to));
    }

    public function testCompletedAndCancelledAreFinal(): void
    {
        $transitions = new BookingStatusTransitions;

        $this->assertTrue($transitions->isFinal(BookingStatus::Returned));
        $this->assertTrue($transitions->isFinal(BookingStatus::Cancelled));
        $this->assertFalse($transitions->isFinal(BookingStatus::Pending));
        $this->assertFalse($transitions->isFinal(BookingStatus::Confirmed));
        $this->assertFalse($transitions->isFinal(BookingStatus::CheckedOut));
    }

    public function testCheckingOutAndReturningRequireInspections(): void
    {
        $transitions = new BookingStatusTransitions;

        $this->assertTrue($transitions->requiresInspection(BookingStatus::CheckedOut));
        $this->assertTrue($transitions->requiresInspection(BookingStatus::Returned));
        $this->assertFalse($transitions->requiresInspection(BookingStatus::Confirmed));
        $this->assertFalse($transitions->requiresInspection(BookingStatus::Cancelled));
    }

    public function testManualTransitionsLeaveOutMovesThatNeedInspections(): void
    {
        $transitions = new BookingStatusTransitions;

        $this->assertSame([BookingStatus::Confirmed, BookingStatus::Cancelled], $transitions->manualFrom(BookingStatus::Pending));
        $this->assertSame([BookingStatus::Cancelled], $transitions->manualFrom(BookingStatus::Confirmed));
        $this->assertSame([], $transitions->manualFrom(BookingStatus::CheckedOut));
        $this->assertSame([], $transitions->manualFrom(BookingStatus::Returned));
    }
}

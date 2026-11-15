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
            'confirmed to active' => [BookingStatus::Confirmed, BookingStatus::Active],
            'confirmed to cancelled' => [BookingStatus::Confirmed, BookingStatus::Cancelled],
            'active to completed' => [BookingStatus::Active, BookingStatus::Completed],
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
            'cancel an active booking' => [BookingStatus::Active, BookingStatus::Cancelled],
            'cancel a completed booking' => [BookingStatus::Completed, BookingStatus::Cancelled],
            'skip from pending to active' => [BookingStatus::Pending, BookingStatus::Active],
            'skip from pending to completed' => [BookingStatus::Pending, BookingStatus::Completed],
            'go backwards from confirmed to pending' => [BookingStatus::Confirmed, BookingStatus::Pending],
            'go backwards from active to confirmed' => [BookingStatus::Active, BookingStatus::Confirmed],
            'reopen a completed booking' => [BookingStatus::Completed, BookingStatus::Active],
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

        $this->assertTrue($transitions->isFinal(BookingStatus::Completed));
        $this->assertTrue($transitions->isFinal(BookingStatus::Cancelled));
        $this->assertFalse($transitions->isFinal(BookingStatus::Pending));
        $this->assertFalse($transitions->isFinal(BookingStatus::Confirmed));
        $this->assertFalse($transitions->isFinal(BookingStatus::Active));
    }
}

<?php

namespace App\Services;

use App\Enums\InspectionCondition;
use App\Enums\InspectionType;
use App\Models\Booking;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Records one inspection per booking item, with its photos, for check-out or return.
 */
class InspectionRecorder
{
    /**
     * Paths stored during the current call, so they can be removed if the transaction fails.
     *
     * @var array<int, string>
     */
    private array $storedPaths = [];

    /**
     * @param  array<int, array{booking_item_id: int, condition: InspectionCondition, notes: string|null, photos: array<int, UploadedFile>}>  $inspections
     * @return Collection<int, Inspection>
     *
     * @throws ValidationException
     */
    public function record(Booking $booking, InspectionType $type, User $performer, array $inspections): Collection
    {
        $booking->loadMissing('items');

        $this->assertEveryItemInspectedOnce($booking, $inspections);

        $recorded = collect();

        foreach ($inspections as $data) {
            $inspection = Inspection::create([
                'booking_item_id' => $data['booking_item_id'],
                'type' => $type,
                'condition' => $data['condition'],
                'notes' => $data['notes'],
                'performed_by' => $performer->id,
                'performed_at' => now(),
            ]);

            foreach ($data['photos'] as $photo) {
                $path = $photo->store('inspections', InspectionPhoto::DISK);

                if ($path === false) {
                    throw ValidationException::withMessages(['inspections' => 'A photo could not be saved. Please try again.']);
                }

                $this->storedPaths[] = $path;
                $inspection->photos()->create(['path' => $path]);
            }

            $recorded->push($inspection);
        }

        return $recorded;
    }

    /**
     * Run the callback, deleting any photos stored by this recorder if it throws.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public function cleanUpOnFailure(callable $callback): mixed
    {
        $this->storedPaths = [];

        try {
            return $callback();
        } catch (Throwable $exception) {
            Storage::disk(InspectionPhoto::DISK)->delete($this->storedPaths);
            $this->storedPaths = [];

            throw $exception;
        }
    }

    /**
     * @param  array<int, array{booking_item_id: int}>  $inspections
     *
     * @throws ValidationException
     */
    private function assertEveryItemInspectedOnce(Booking $booking, array $inspections): void
    {
        $expected = $booking->items->modelKeys();
        $given = array_map(fn (array $data): int => $data['booking_item_id'], $inspections);

        sort($expected);
        sort($given);

        if ($expected !== $given) {
            throw ValidationException::withMessages([
                'inspections' => 'Inspect every item on the booking exactly once.',
            ]);
        }
    }
}

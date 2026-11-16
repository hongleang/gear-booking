<?php

namespace App\Http\Requests;

use App\Enums\InspectionCondition;
use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Shared validation for check-out and return: one inspection per item, each with photos.
 */
abstract class InspectBookingRequest extends FormRequest
{
    public const MAX_PHOTOS = 6;

    /**
     * Largest photo accepted, in kilobytes (5 MB).
     */
    public const MAX_PHOTO_KILOBYTES = 5120;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'inspections' => ['required', 'array'],
            'inspections.*.booking_item_id' => ['required', 'integer', 'distinct', Rule::in($this->booking()->items()->pluck('id')->all())],
            'inspections.*.condition' => ['required', Rule::enum(InspectionCondition::class)],
            'inspections.*.notes' => ['nullable', 'string', 'max:2000'],
            'inspections.*.photos' => ['required', 'array', 'min:1', 'max:'.self::MAX_PHOTOS],
            'inspections.*.photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_PHOTO_KILOBYTES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'inspections.*.photos.required' => 'Add at least one photo of this item.',
            'inspections.*.photos.min' => 'Add at least one photo of this item.',
            'inspections.*.photos.max' => 'Add no more than '.self::MAX_PHOTOS.' photos per item.',
            'inspections.*.photos.*.image' => 'Each photo must be a JPG, PNG or WebP image.',
            'inspections.*.photos.*.mimes' => 'Each photo must be a JPG, PNG or WebP image.',
            'inspections.*.photos.*.max' => 'Each photo must be 5 MB or smaller.',
        ];
    }

    /**
     * @return array<int, array{booking_item_id: int, condition: InspectionCondition, notes: string|null, photos: array<int, UploadedFile>}>
     */
    public function inspections(): array
    {
        /** @var array<int, array{booking_item_id: int|string, condition: string, notes?: string|null}> $rows */
        $rows = array_values($this->validated('inspections'));

        return array_map(function (array $row, int $index): array {
            /** @var array<int, UploadedFile> $photos */
            $photos = array_values((array) $this->file("inspections.{$index}.photos", []));

            return [
                'booking_item_id' => (int) $row['booking_item_id'],
                'condition' => InspectionCondition::from($row['condition']),
                'notes' => isset($row['notes']) && $row['notes'] !== '' ? $row['notes'] : null,
                'photos' => $photos,
            ];
        }, $rows, array_keys($rows));
    }

    protected function booking(): Booking
    {
        /** @var Booking $booking */
        $booking = $this->route('booking');

        return $booking;
    }
}

<?php

namespace App\Data;

use App\Enums\BookingStatus;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Support\Validation\ValidationContext;

#[MapName(SnakeCaseMapper::class)]
class BookingIndexFilters extends Data
{
    public const PER_PAGE_OPTIONS = [10, 25, 50];

    public function __construct(
        public ?BookingStatus $status = null,
        #[DateFormat('Y-m-d')]
        public ?string $from = null,
        #[DateFormat('Y-m-d')]
        public ?string $to = null,
        #[In(self::PER_PAGE_OPTIONS)]
        public int $perPage = self::PER_PAGE_OPTIONS[0],
    ) {}

    /**
     * The end of the range may not come before its start, when both are given.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(ValidationContext $context): array
    {
        $payload = is_array($context->payload) ? $context->payload : [];

        if (! isset($payload['from'], $payload['to'])) {
            return [];
        }

        return [
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * Drop empty query values so the constructor defaults apply.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        return array_filter(
            $properties,
            fn (mixed $value): bool => $value !== null && $value !== '',
        );
    }
}

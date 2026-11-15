<?php

namespace App\Data;

use App\Enums\EquipmentStatus;
use App\Enums\SortDirection;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Exists;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class EquipmentIndexFilters extends Data
{
    public const SORTABLE_COLUMNS = ['name', 'serial_number', 'daily_rate_cents', 'status', 'created_at'];

    public const PER_PAGE_OPTIONS = [10, 25, 50];

    public function __construct(
        #[Max(100)]
        public string $search = '',
        #[Exists('equipment_categories', 'id')]
        public ?int $categoryId = null,
        public ?EquipmentStatus $status = null,
        #[In(self::SORTABLE_COLUMNS)]
        public string $sort = 'name',
        public SortDirection $direction = SortDirection::Asc,
        #[In(self::PER_PAGE_OPTIONS)]
        public int $perPage = self::PER_PAGE_OPTIONS[0],
    ) {}

    /**
     * Drop empty query values so the constructor defaults apply, and trim the search term.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        $properties = array_filter(
            $properties,
            fn (mixed $value): bool => $value !== null && $value !== '',
        );

        if (isset($properties['search']) && is_string($properties['search'])) {
            $properties['search'] = trim($properties['search']);
        }

        return $properties;
    }
}

<?php

namespace App\Http\Controllers;

use App\Data\EquipmentIndexFilters;
use App\Enums\EquipmentStatus;
use App\Http\Requests\StoreEquipmentRequest;
use App\Http\Requests\UpdateEquipmentRequest;
use App\Http\Resources\EquipmentCategoryResource;
use App\Http\Resources\EquipmentResource;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EquipmentController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Equipment::class);

        $filters = EquipmentIndexFilters::validateAndCreate($request);

        $equipment = Equipment::query()
            ->with('category')
            ->when($filters->search !== '', function ($query) use ($filters): void {
                $term = '%'.addcslashes($filters->search, '%_\\').'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('serial_number', 'like', $term);
                });
            })
            ->when($filters->categoryId !== null, fn ($query) => $query->where('equipment_category_id', $filters->categoryId))
            ->when(
                $filters->status !== null,
                fn ($query) => $query->where('status', $filters->status),
                fn ($query) => $query->where('status', '!=', EquipmentStatus::Retired),
            )
            ->orderBy($filters->sort, $filters->direction->value)
            ->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();

        return Inertia::render('equipment/Index', [
            'equipment' => EquipmentResource::collection($equipment),
            'filters' => $filters,
            'categories' => $this->categoryOptions(),
            'statuses' => array_map(fn (EquipmentStatus $status): string => $status->value, EquipmentStatus::cases()),
            'can' => [
                'create' => $request->user()?->can('create', Equipment::class) ?? false,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Equipment::class);

        return Inertia::render('equipment/Create', [
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function store(StoreEquipmentRequest $request): RedirectResponse
    {
        Equipment::create($request->equipmentAttributes());

        return to_route('equipment.index')->with('success', 'Equipment created.');
    }

    public function edit(Equipment $equipment): Response
    {
        Gate::authorize('update', $equipment);

        return Inertia::render('equipment/Edit', [
            'equipment' => new EquipmentResource($equipment->load('category')),
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function update(UpdateEquipmentRequest $request, Equipment $equipment): RedirectResponse
    {
        $equipment->update($request->equipmentAttributes());

        return to_route('equipment.index')->with('success', 'Equipment updated.');
    }

    public function retire(Equipment $equipment): RedirectResponse
    {
        Gate::authorize('retire', $equipment);

        $equipment->update(['status' => EquipmentStatus::Retired]);

        return to_route('equipment.index')->with('success', "{$equipment->name} retired.");
    }

    private function categoryOptions(): AnonymousResourceCollection
    {
        return EquipmentCategoryResource::collection(EquipmentCategory::query()->orderBy('name')->get());
    }
}

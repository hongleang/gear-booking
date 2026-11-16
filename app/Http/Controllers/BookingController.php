<?php

namespace App\Http\Controllers;

use App\Actions\ChangeBookingStatus;
use App\Actions\CheckOutBooking;
use App\Actions\CreateBooking;
use App\Actions\ReturnBooking;
use App\Actions\UpdateBooking;
use App\Data\BookingIndexFilters;
use App\Enums\BookingStatus;
use App\Enums\EquipmentStatus;
use App\Http\Requests\AvailableEquipmentRequest;
use App\Http\Requests\CheckOutBookingRequest;
use App\Http\Requests\ReturnBookingRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingRequest;
use App\Http\Requests\UpdateBookingStatusRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\EquipmentCalendarResource;
use App\Http\Resources\EquipmentResource;
use App\Models\Booking;
use App\Models\Equipment;
use App\Models\User;
use App\Services\BookingAvailability;
use App\Services\BookingStatusTransitions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    /**
     * Days shown on the availability calendar, starting today.
     */
    private const CALENDAR_DAYS = 30;

    private const CALENDAR_PER_PAGE = 15;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Booking::class);

        $filters = BookingIndexFilters::validateAndCreate($request);

        $bookings = Booking::query()
            ->with(['customer', 'items'])
            ->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status))
            ->when($filters->from !== null, fn (Builder $query) => $query->where('end_date', '>=', CarbonImmutable::parse($filters->from)))
            ->when($filters->to !== null, fn (Builder $query) => $query->where('start_date', '<=', CarbonImmutable::parse($filters->to)))
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate($filters->perPage)
            ->withQueryString();

        return Inertia::render('bookings/Index', [
            'bookings' => BookingResource::collection($bookings),
            'filters' => $filters,
            'statuses' => array_map(fn (BookingStatus $status): string => $status->value, BookingStatus::cases()),
            'can' => [
                'create' => $request->user()?->can('create', Booking::class) ?? false,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Booking::class);

        return Inertia::render('bookings/Create');
    }

    /**
     * JSON list of equipment that can be booked for the given dates.
     */
    public function availableEquipment(AvailableEquipmentRequest $request, BookingAvailability $availability): AnonymousResourceCollection
    {
        $inService = Equipment::query()
            ->where('status', EquipmentStatus::Available)
            ->with('category')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $bookedIds = $availability->unavailableEquipmentIds(
            $inService->modelKeys(),
            $request->startDate(),
            $request->endDate(),
        );

        return EquipmentResource::collection($inService->whereNotIn('id', $bookedIds)->values());
    }

    public function calendar(Request $request): Response
    {
        Gate::authorize('viewAny', Booking::class);

        $start = CarbonImmutable::today();
        $end = $start->addDays(self::CALENDAR_DAYS - 1);

        $equipment = Equipment::query()
            ->where('status', '!=', EquipmentStatus::Retired)
            ->with([
                'category',
                'bookingItems' => fn ($query) => $query
                    ->whereHas('booking', fn (Builder $booking) => $booking
                        ->whereIn('status', BookingStatus::occupying())
                        ->where('start_date', '<=', $end)
                        ->where('end_date', '>=', $start))
                    ->with('booking.customer'),
            ])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::CALENDAR_PER_PAGE)
            ->withQueryString();

        $days = collect(range(0, self::CALENDAR_DAYS - 1))
            ->map(fn (int $offset): string => $start->addDays($offset)->toDateString())
            ->all();

        return Inertia::render('bookings/Calendar', [
            'equipment' => EquipmentCalendarResource::collection($equipment),
            'days' => $days,
        ]);
    }

    public function show(Request $request, Booking $booking, BookingStatusTransitions $transitions): Response
    {
        Gate::authorize('view', $booking);

        $booking->load([
            'customer',
            'items.equipment',
            'items.inspections.photos',
            'items.inspections.performer',
        ]);

        $user = $request->user();

        return Inertia::render('bookings/Show', [
            'booking' => new BookingResource($booking),
            'allowedTransitions' => Gate::allows('changeStatus', $booking)
                ? array_map(fn (BookingStatus $status): string => $status->value, $transitions->manualFrom($booking->status))
                : [],
            'can' => [
                'checkOut' => $booking->status === BookingStatus::Confirmed
                    && ! CarbonImmutable::today()->lt($booking->start_date)
                    && ($user?->can('checkOut', $booking) ?? false),
                'return' => $booking->status === BookingStatus::CheckedOut
                    && ($user?->can('return', $booking) ?? false),
            ],
            'checkOutOpensOn' => $booking->status === BookingStatus::Confirmed && CarbonImmutable::today()->lt($booking->start_date)
                ? $booking->start_date->toDateString()
                : null,
        ]);
    }

    public function store(StoreBookingRequest $request, CreateBooking $createBooking): RedirectResponse
    {
        $booking = $createBooking->handle(
            $request->customer(),
            $request->startDate(),
            $request->endDate(),
            $request->equipmentIds(),
        );

        return to_route('bookings.show', $booking)->with('success', 'Booking created.');
    }

    public function update(UpdateBookingRequest $request, Booking $booking, UpdateBooking $updateBooking): RedirectResponse
    {
        $updateBooking->handle(
            $booking,
            $request->customer(),
            $request->startDate(),
            $request->endDate(),
            $request->equipmentIds(),
        );

        return back()->with('success', 'Booking updated.');
    }

    public function updateStatus(
        UpdateBookingStatusRequest $request,
        Booking $booking,
        ChangeBookingStatus $changeBookingStatus,
    ): RedirectResponse {
        $changeBookingStatus->handle($booking, $request->status());

        return back()->with('success', 'Booking status updated.');
    }

    public function checkOut(CheckOutBookingRequest $request, Booking $booking, CheckOutBooking $checkOutBooking): RedirectResponse
    {
        $user = $request->user();

        $checkOutBooking->handle($booking, $user, $request->inspections());

        return to_route('bookings.show', $booking)->with('success', 'Booking checked out.');
    }

    public function return(ReturnBookingRequest $request, Booking $booking, ReturnBooking $returnBooking): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $returnBooking->handle($booking, $user, $request->inspections());

        return to_route('bookings.show', $booking)->with('success', 'Booking returned.');
    }
}

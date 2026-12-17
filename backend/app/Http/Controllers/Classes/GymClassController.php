<?php

declare(strict_types=1);

namespace App\Http\Controllers\Classes;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Classes\StoreGymClassRequest;
use App\Models\ClassBooking;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\User;
use App\Services\ClassBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GymClassController extends Controller
{
    public function __construct(private readonly ClassBookingService $bookingService) {}

    public function index(): JsonResponse
    {
        $classes = GymClass::query()
            ->with('trainer:id,name')
            ->withCount([
                'bookings as confirmed_count' => fn ($q) => $q->where('status', BookingStatus::Confirmed->value),
            ])
            ->orderBy('starts_at')
            ->get()
            ->map(fn (GymClass $c): array => [
                'id' => $c->id,
                'title' => $c->title,
                'trainer_name' => $c->trainer->name,
                'starts_at' => $c->starts_at->format('Y-m-d H:i'),
                'duration_minutes' => $c->duration_minutes,
                'capacity' => $c->capacity,
                'confirmed_count' => $c->confirmed_count,
                'location' => $c->location,
                'status' => $c->status->value,
            ]);

        $trainers = User::query()
            ->where('role', UserRole::Trainer->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'classes' => $classes,
            'trainers' => $trainers,
        ]);
    }

    public function store(StoreGymClassRequest $request): JsonResponse
    {
        $gymClass = GymClass::create($request->validated());

        return response()->json([
            'message' => 'Class scheduled.',
            'id' => $gymClass->id,
        ], 201);
    }

    public function show(GymClass $gymClass): JsonResponse
    {
        $gymClass->load(['trainer:id,name', 'bookings.member.user:id,name,email']);

        $members = Member::query()
            ->with('user:id,name')
            ->orderBy('id')
            ->get()
            ->map(fn (Member $m): array => [
                'id' => $m->id,
                'name' => $m->user->name,
                'member_code' => $m->member_code,
            ]);

        return response()->json([
            'gymClass' => [
                'id' => $gymClass->id,
                'title' => $gymClass->title,
                'description' => $gymClass->description,
                'trainer_name' => $gymClass->trainer->name,
                'starts_at' => $gymClass->starts_at->format('Y-m-d H:i'),
                'duration_minutes' => $gymClass->duration_minutes,
                'capacity' => $gymClass->capacity,
                'location' => $gymClass->location,
                'status' => $gymClass->status->value,
            ],
            'bookings' => $gymClass->bookings->map(fn (ClassBooking $b): array => [
                'id' => $b->id,
                'member_name' => $b->member->user->name,
                'member_code' => $b->member->member_code,
                'status' => $b->status->value,
            ]),
            'members' => $members,
        ]);
    }

    public function book(Request $request, GymClass $gymClass): JsonResponse
    {
        $validated = $request->validate([
            'member_id' => ['required', 'integer', 'exists:members,id'],
        ]);

        $member = Member::findOrFail($validated['member_id']);
        $booking = $this->bookingService->book($gymClass, $member);

        return response()->json([
            'message' => 'Member booked.',
            'booking_id' => $booking->id,
        ], 201);
    }

    public function cancelBooking(ClassBooking $booking): JsonResponse
    {
        $this->bookingService->cancel($booking);

        return response()->json([
            'message' => 'Booking cancelled.',
        ]);
    }
}

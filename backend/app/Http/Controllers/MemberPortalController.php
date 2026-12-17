<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\GymClassStatus;
use App\Models\AttendanceLog;
use App\Models\ClassBooking;
use App\Models\GymClass;
use App\Models\Payment;
use App\Services\ClassBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberPortalController extends Controller
{
    public function __construct(private readonly ClassBookingService $bookingService) {}

    public function index(Request $request): JsonResponse
    {
        $member = $request->user()->member;

        if (! $member) {
            return response()->json([
                'member' => null,
                'activeSubscription' => null,
                'payments' => [],
                'upcomingClasses' => [],
                'attendanceLogs' => [],
            ]);
        }

        $activeSub = $member->activeSubscription()->with('plan:id,name')->first();

        $payments = $member->payments()
            ->orderByDesc('paid_at')
            ->limit(10)
            ->get()
            ->map(fn (Payment $p): array => [
                'id' => $p->id,
                'amount_cents' => $p->amount_cents,
                'payment_method' => $p->payment_method->value,
                'paid_at' => $p->paid_at->toDateString(),
            ]);

        $memberBookings = ClassBooking::query()
            ->where('member_id', $member->id)
            ->where('status', BookingStatus::Confirmed->value)
            ->pluck('id', 'gym_class_id');

        $upcomingClasses = GymClass::query()
            ->with('trainer:id,name')
            ->withCount([
                'bookings as confirmed_count' => fn ($q) => $q->where('status', BookingStatus::Confirmed->value),
            ])
            ->where('status', GymClassStatus::Scheduled->value)
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(10)
            ->get()
            ->map(fn (GymClass $c): array => [
                'id' => $c->id,
                'title' => $c->title,
                'trainer_name' => $c->trainer->name,
                'starts_at' => $c->starts_at->format('Y-m-d H:i'),
                'capacity' => $c->capacity,
                'confirmed_count' => $c->confirmed_count,
                'booking_id' => $memberBookings->get($c->id),
            ]);

        $attendanceLogs = $member->attendanceLogs()
            ->orderByDesc('checked_in_at')
            ->limit(10)
            ->get()
            ->map(fn (AttendanceLog $log): array => [
                'id' => $log->id,
                'checked_in_at' => $log->checked_in_at->format('Y-m-d H:i'),
                'checked_out_at' => $log->checked_out_at?->format('Y-m-d H:i'),
            ]);

        return response()->json([
            'member' => [
                'id' => $member->id,
                'member_code' => $member->member_code,
                'status' => $member->status->value,
            ],
            'activeSubscription' => $activeSub ? [
                'plan_name' => $activeSub->plan->name,
                'starts_at' => $activeSub->starts_at->toDateString(),
                'ends_at' => $activeSub->ends_at->toDateString(),
            ] : null,
            'payments' => $payments,
            'upcomingClasses' => $upcomingClasses,
            'attendanceLogs' => $attendanceLogs,
        ]);
    }

    public function book(Request $request, GymClass $gymClass): JsonResponse
    {
        $member = $request->user()->member;
        abort_if($member === null, 403);

        $booking = $this->bookingService->book($gymClass, $member);

        return response()->json([
            'message' => 'Class booked.',
            'booking_id' => $booking->id,
        ], 201);
    }

    public function cancel(Request $request, ClassBooking $booking): JsonResponse
    {
        $member = $request->user()->member;
        abort_if($member === null || $booking->member_id !== $member->id, 403);

        $this->bookingService->cancel($booking);

        return response()->json([
            'message' => 'Booking cancelled.',
        ]);
    }
}

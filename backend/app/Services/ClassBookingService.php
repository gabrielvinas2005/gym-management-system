<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\GymClassStatus;
use App\Models\ClassBooking;
use App\Models\GymClass;
use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassBookingService
{
    /**
     * @throws ValidationException
     */
    public function book(GymClass $gymClass, Member $member): ClassBooking
    {
        return DB::transaction(function () use ($gymClass, $member): ClassBooking {
            $lockedClass = GymClass::query()->whereKey($gymClass->id)->lockForUpdate()->firstOrFail();

            if ($lockedClass->status !== GymClassStatus::Scheduled) {
                throw ValidationException::withMessages([
                    'class' => 'This class is not open for booking.',
                ]);
            }

            $existing = ClassBooking::query()
                ->where('gym_class_id', $lockedClass->id)
                ->where('member_id', $member->id)
                ->first();

            if ($existing && $existing->status === BookingStatus::Confirmed) {
                throw ValidationException::withMessages([
                    'member_id' => 'Member is already booked for this class.',
                ]);
            }

            if ($lockedClass->confirmedBookingsCount() >= $lockedClass->capacity) {
                throw ValidationException::withMessages([
                    'class' => 'This class has reached full capacity.',
                ]);
            }

            if ($existing) {
                $existing->update([
                    'status' => BookingStatus::Confirmed,
                    'booked_at' => now(),
                ]);

                return $existing->fresh();
            }

            return ClassBooking::create([
                'gym_class_id' => $lockedClass->id,
                'member_id' => $member->id,
                'status' => BookingStatus::Confirmed,
                'booked_at' => now(),
            ]);
        });
    }

    public function cancel(ClassBooking $booking): ClassBooking
    {
        $booking->update(['status' => BookingStatus::Cancelled]);

        return $booking->fresh();
    }
}

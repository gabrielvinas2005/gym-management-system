<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\Member;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    /**
     * @throws ValidationException
     */
    public function checkIn(Member $member, ?User $staff = null, string $method = 'manual'): AttendanceLog
    {
        if (! $member->isActive()) {
            throw ValidationException::withMessages([
                'member' => "Member {$member->member_code} is {$member->status->value} and cannot check in.",
            ]);
        }

        if (! $member->activeSubscription()->exists()) {
            throw ValidationException::withMessages([
                'member' => "Member {$member->member_code} does not have an active subscription.",
            ]);
        }

        $openVisit = AttendanceLog::query()
            ->where('member_id', $member->id)
            ->whereNull('checked_out_at')
            ->exists();

        if ($openVisit) {
            throw ValidationException::withMessages([
                'member' => "Member {$member->member_code} is already checked in.",
            ]);
        }

        return AttendanceLog::create([
            'member_id' => $member->id,
            'checked_in_at' => now(),
            'checked_in_by' => $staff?->id,
            'method' => $method,
        ]);
    }

    public function checkOut(AttendanceLog $log): AttendanceLog
    {
        if ($log->checked_out_at === null) {
            $log->update(['checked_out_at' => now()]);
        }

        return $log->fresh();
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\Member;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendanceService) {}

    public function index(): JsonResponse
    {
        $logs = AttendanceLog::query()
            ->with('member.user:id,name')
            ->orderByDesc('checked_in_at')
            ->limit(50)
            ->get()
            ->map(fn (AttendanceLog $log): array => [
                'id' => $log->id,
                'member_name' => $log->member->user->name,
                'member_code' => $log->member->member_code,
                'checked_in_at' => $log->checked_in_at->format('Y-m-d H:i'),
                'checked_out_at' => $log->checked_out_at?->format('Y-m-d H:i'),
                'method' => $log->method,
            ]);

        return response()->json([
            'logs' => $logs,
        ]);
    }

    public function checkIn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'member_code' => ['required', 'string'],
            'method' => ['sometimes', 'string', 'in:manual,qr'],
        ]);

        $member = Member::query()
            ->whereRaw('UPPER(member_code) = ?', [mb_strtoupper(trim($validated['member_code']))])
            ->first();

        if (! $member) {
            throw ValidationException::withMessages([
                'member_code' => 'No member found with that code.',
            ]);
        }

        $log = $this->attendanceService->checkIn(
            member: $member,
            staff: $request->user(),
            method: $validated['method'] ?? 'manual',
        );

        return response()->json([
            'message' => "Checked in {$member->member_code}.",
            'id' => $log->id,
        ], 201);
    }

    public function checkOut(AttendanceLog $attendanceLog): JsonResponse
    {
        $this->attendanceService->checkOut($attendanceLog);

        return response()->json([
            'message' => 'Member checked out.',
        ]);
    }
}

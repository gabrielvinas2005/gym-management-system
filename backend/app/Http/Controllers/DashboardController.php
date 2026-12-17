<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\GymClassStatus;
use App\Enums\MemberStatus;
use App\Enums\SubscriptionStatus;
use App\Models\AttendanceLog;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $today = now()->startOfDay();

        $activeMembers = Member::query()
            ->where('status', MemberStatus::Active->value)
            ->count();

        $monthlyRevenueCents = (int) Payment::query()
            ->whereBetween('paid_at', [$today->copy()->startOfMonth(), now()])
            ->sum('amount_cents');

        $todaysCheckIns = AttendanceLog::query()
            ->whereDate('checked_in_at', $today->toDateString())
            ->count();

        $expiringSoonCount = Subscription::query()
            ->where('status', SubscriptionStatus::Active->value)
            ->whereBetween('ends_at', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])
            ->count();

        $upcomingClasses = GymClass::query()
            ->with('trainer:id,name')
            ->where('status', GymClassStatus::Scheduled->value)
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(5)
            ->get()
            ->map(fn (GymClass $c): array => [
                'id' => $c->id,
                'title' => $c->title,
                'trainer_name' => $c->trainer->name,
                'starts_at' => $c->starts_at->format('Y-m-d H:i'),
                'location' => $c->location,
            ]);

        return response()->json([
            'kpis' => [
                'active_members' => $activeMembers,
                'monthly_revenue_cents' => $monthlyRevenueCents,
                'todays_check_ins' => $todaysCheckIns,
                'expiring_soon_count' => $expiringSoonCount,
            ],
            'upcomingClasses' => $upcomingClasses,
        ]);
    }
}

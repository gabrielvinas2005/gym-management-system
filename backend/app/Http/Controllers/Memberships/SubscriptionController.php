<?php

declare(strict_types=1);

namespace App\Http\Controllers\Memberships;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Memberships\StoreSubscriptionRequest;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Services\MembershipService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(private readonly MembershipService $membershipService) {}

    public function index(): JsonResponse
    {
        $subscriptions = Subscription::query()
            ->with(['member.user:id,name,email', 'plan:id,name,duration_days,price_cents', 'payments'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (Subscription $sub): array => [
                'id' => $sub->id,
                'member_id' => $sub->member_id,
                'member_name' => $sub->member->user->name,
                'member_code' => $sub->member->member_code,
                'plan_name' => $sub->plan->name,
                'starts_at' => $sub->starts_at->toDateString(),
                'ends_at' => $sub->ends_at->toDateString(),
                'status' => $sub->status->value,
                'total_paid_cents' => $sub->payments->sum('amount_cents'),
            ]);

        $members = Member::query()
            ->with('user:id,name')
            ->orderBy('id')
            ->get()
            ->map(fn (Member $m): array => [
                'id' => $m->id,
                'name' => $m->user->name,
                'member_code' => $m->member_code,
            ]);

        $plans = MembershipPlan::query()->where('is_active', true)->orderBy('duration_days')->get();

        return response()->json([
            'subscriptions' => $subscriptions,
            'members' => $members,
            'plans' => $plans,
        ]);
    }

    public function store(StoreSubscriptionRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $member = Member::findOrFail($validated['member_id']);
        $plan = MembershipPlan::findOrFail($validated['membership_plan_id']);

        $paymentData = ! empty($validated['record_payment']) ? [
            'amount_cents' => $validated['amount_cents'] ?? $plan->price_cents,
            'payment_method' => $validated['payment_method'] ?? PaymentMethod::Cash->value,
            'reference_number' => $validated['reference_number'] ?? null,
        ] : null;

        $subscription = $this->membershipService->subscribe(
            member: $member,
            plan: $plan,
            startsAt: ! empty($validated['starts_at']) ? Carbon::parse($validated['starts_at']) : null,
            paymentData: $paymentData,
            recordedBy: $request->user(),
            notes: $validated['notes'] ?? null,
        );

        return response()->json([
            'message' => 'Subscription assigned.',
            'id' => $subscription->id,
        ], 201);
    }

    public function renew(Request $request, Subscription $subscription): JsonResponse
    {
        $this->membershipService->renew(
            subscription: $subscription,
            paymentData: ['payment_method' => $request->input('payment_method', PaymentMethod::Cash->value)],
            recordedBy: $request->user(),
        );

        return response()->json([
            'message' => 'Subscription renewed.',
        ]);
    }

    public function cancel(Subscription $subscription): JsonResponse
    {
        $this->membershipService->cancel($subscription);

        return response()->json([
            'message' => 'Subscription cancelled.',
        ]);
    }
}

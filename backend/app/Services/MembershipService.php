<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MembershipService
{
    /**
     * @param  array<string, mixed>|null  $paymentData
     */
    public function subscribe(
        Member $member,
        MembershipPlan $plan,
        ?Carbon $startsAt = null,
        ?array $paymentData = null,
        ?User $recordedBy = null,
        ?string $notes = null,
    ): Subscription {
        return DB::transaction(function () use ($member, $plan, $startsAt, $paymentData, $recordedBy, $notes): Subscription {
            $start = ($startsAt ?? now())->startOfDay();
            $end = $start->copy()->addDays($plan->duration_days);

            $subscription = Subscription::create([
                'member_id' => $member->id,
                'membership_plan_id' => $plan->id,
                'starts_at' => $start->toDateString(),
                'ends_at' => $end->toDateString(),
                'status' => SubscriptionStatus::Active,
                'notes' => $notes,
            ]);

            if ($member->status !== MemberStatus::Active) {
                $member->update(['status' => MemberStatus::Active]);
            }

            if ($paymentData !== null) {
                $this->recordPayment($subscription, $paymentData, $recordedBy);
            }

            return $subscription->load(['plan', 'member.user', 'payments']);
        });
    }

    /**
     * @param  array<string, mixed>|null  $paymentData
     */
    public function renew(
        Subscription $subscription,
        ?MembershipPlan $plan = null,
        ?array $paymentData = null,
        ?User $recordedBy = null,
    ): Subscription {
        $targetPlan = $plan ?? $subscription->plan;
        $baseDate = $subscription->ends_at->greaterThanOrEqualTo(now()->startOfDay())
            ? $subscription->ends_at->copy()->addDay()
            : now()->startOfDay();

        return $this->subscribe(
            member: $subscription->member,
            plan: $targetPlan,
            startsAt: $baseDate,
            paymentData: $paymentData,
            recordedBy: $recordedBy,
            notes: "Renewed from subscription #{$subscription->id}",
        );
    }

    public function cancel(Subscription $subscription): Subscription
    {
        $subscription->update(['status' => SubscriptionStatus::Cancelled]);

        return $subscription->fresh();
    }

    /**
     * @param  array<string, mixed>  $paymentData
     */
    public function recordPayment(Subscription $subscription, array $paymentData, ?User $recordedBy = null): Payment
    {
        return Payment::create([
            'subscription_id' => $subscription->id,
            'member_id' => $subscription->member_id,
            'amount_cents' => (int) ($paymentData['amount_cents'] ?? $subscription->plan->price_cents),
            'payment_method' => $paymentData['payment_method'] ?? PaymentMethod::Cash->value,
            'paid_at' => $paymentData['paid_at'] ?? now(),
            'reference_number' => $paymentData['reference_number'] ?? null,
            'recorded_by' => $recordedBy?->id,
        ]);
    }
}

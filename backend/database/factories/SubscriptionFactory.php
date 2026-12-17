<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->startOfDay();

        return [
            'member_id' => Member::factory(),
            'membership_plan_id' => MembershipPlan::factory(),
            'starts_at' => $startsAt->toDateString(),
            'ends_at' => $startsAt->copy()->addDays(30)->toDateString(),
            'status' => SubscriptionStatus::Active,
            'notes' => null,
        ];
    }
}

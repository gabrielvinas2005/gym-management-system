<?php

declare(strict_types=1);

use App\Enums\MemberStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Models\User;

it('forbids trainer and member from membership plans and subscriptions routes', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->getJson('/api/membership-plans')->assertForbidden();
    $this->actingAs($user)->getJson('/api/subscriptions')->assertForbidden();
})->with([UserRole::Trainer, UserRole::Member]);

it('allows staff to create and update membership plans', function (): void {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->postJson('/api/membership-plans', [
            'name' => 'Gold Monthly',
            'duration_days' => 30,
            'price_cents' => 7900,
        ])
        ->assertCreated();

    $plan = MembershipPlan::where('name', 'Gold Monthly')->first();
    expect($plan)->not->toBeNull()
        ->and($plan->is_active)->toBeTrue();

    $this->actingAs($staff)
        ->putJson("/api/membership-plans/{$plan->id}", [
            'name' => 'Gold Monthly',
            'duration_days' => 30,
            'price_cents' => 7900,
            'is_active' => false,
        ])
        ->assertOk();

    expect($plan->fresh()->is_active)->toBeFalse();
});

it('assigns subscription with payment, renews, and cancels', function (): void {
    $staff = User::factory()->staff()->create();
    $member = Member::factory()->expired()->create();
    $plan = MembershipPlan::factory()->create(['duration_days' => 30, 'price_cents' => 5000]);

    $this->actingAs($staff)
        ->postJson('/api/subscriptions', [
            'member_id' => $member->id,
            'membership_plan_id' => $plan->id,
            'starts_at' => now()->toDateString(),
            'record_payment' => true,
            'payment_method' => 'card',
        ])
        ->assertCreated();

    $subscription = Subscription::where('member_id', $member->id)->first();
    expect($subscription)->not->toBeNull()
        ->and($subscription->isCurrentlyActive())->toBeTrue()
        ->and($subscription->payments()->sum('amount_cents'))->toBe(5000)
        ->and($member->fresh()->status)->toBe(MemberStatus::Active);

    $this->actingAs($staff)->postJson("/api/subscriptions/{$subscription->id}/renew")->assertOk();
    expect(Subscription::where('member_id', $member->id)->count())->toBe(2);

    $this->actingAs($staff)->postJson("/api/subscriptions/{$subscription->id}/cancel")->assertOk();
    expect($subscription->fresh()->status)->toBe(SubscriptionStatus::Cancelled);
});

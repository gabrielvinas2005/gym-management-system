<?php

declare(strict_types=1);

use App\Enums\BookingStatus;
use App\Models\AttendanceLog;
use App\Models\ClassBooking;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;

it('returns live KPIs on /api/dashboard for staff-side users', function (): void {
    $staff = User::factory()->staff()->create();
    $member = Member::factory()->create();
    $sub = Subscription::factory()->for($member)->create([
        'ends_at' => now()->addDays(3)->toDateString(),
    ]);
    Payment::create([
        'subscription_id' => $sub->id,
        'member_id' => $member->id,
        'amount_cents' => 4900,
        'payment_method' => 'cash',
        'paid_at' => now(),
    ]);
    AttendanceLog::create([
        'member_id' => $member->id,
        'checked_in_at' => now(),
        'method' => 'manual',
    ]);
    GymClass::factory()->create(['starts_at' => now()->addDay()]);

    $this->actingAs($staff)
        ->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonPath('kpis.active_members', 1)
        ->assertJsonPath('kpis.monthly_revenue_cents', 4900)
        ->assertJsonPath('kpis.todays_check_ins', 1)
        ->assertJsonPath('kpis.expiring_soon_count', 1)
        ->assertJsonCount(1, 'upcomingClasses');
});

it('allows member to view portal, book a class, and cancel their own booking', function (): void {
    $member = Member::factory()->create(['member_code' => 'MEM-PORTAL']);
    $otherMember = Member::factory()->create();
    $gymClass = GymClass::factory()->create(['starts_at' => now()->addDay(), 'capacity' => 5]);

    $this->actingAs($member->user)
        ->getJson('/api/portal')
        ->assertOk()
        ->assertJsonPath('member.member_code', 'MEM-PORTAL')
        ->assertJsonCount(1, 'upcomingClasses');

    $this->actingAs($member->user)
        ->postJson("/api/portal/classes/{$gymClass->id}/book")
        ->assertCreated();

    $booking = ClassBooking::where('gym_class_id', $gymClass->id)->where('member_id', $member->id)->first();
    expect($booking->status)->toBe(BookingStatus::Confirmed);

    // Other member cannot cancel someone else's booking
    $this->actingAs($otherMember->user)
        ->deleteJson("/api/portal/bookings/{$booking->id}")
        ->assertForbidden();

    $this->actingAs($member->user)
        ->deleteJson("/api/portal/bookings/{$booking->id}")
        ->assertOk();

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
});

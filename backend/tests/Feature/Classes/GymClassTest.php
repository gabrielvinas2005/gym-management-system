<?php

declare(strict_types=1);

use App\Enums\BookingStatus;
use App\Models\ClassBooking;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\User;

it('allows trainer read-only access to classes and forbids member', function (): void {
    $trainer = User::factory()->trainer()->create();
    $memberUser = User::factory()->member()->create();
    $gymClass = GymClass::factory()->create(['trainer_id' => $trainer->id]);

    $this->actingAs($trainer)->getJson('/api/classes')->assertOk();
    $this->actingAs($trainer)->getJson("/api/classes/{$gymClass->id}")->assertOk();
    $this->actingAs($trainer)->postJson('/api/classes', [])->assertForbidden();

    $this->actingAs($memberUser)->getJson('/api/classes')->assertForbidden();
});

it('schedules a class, books a member, enforces capacity, and cancels booking', function (): void {
    $staff = User::factory()->staff()->create();
    $trainer = User::factory()->trainer()->create();
    $m1 = Member::factory()->create();
    $m2 = Member::factory()->create();

    $this->actingAs($staff)
        ->postJson('/api/classes', [
            'title' => 'HIIT Express',
            'trainer_id' => $trainer->id,
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'duration_minutes' => 45,
            'capacity' => 1,
            'location' => 'Room 1',
        ])
        ->assertCreated();

    $gymClass = GymClass::where('title', 'HIIT Express')->first();
    expect($gymClass)->not->toBeNull();

    $this->actingAs($staff)
        ->postJson("/api/classes/{$gymClass->id}/book", ['member_id' => $m1->id])
        ->assertCreated();

    $booking = ClassBooking::where('gym_class_id', $gymClass->id)->where('member_id', $m1->id)->first();
    expect($booking->status)->toBe(BookingStatus::Confirmed);

    $this->actingAs($staff)
        ->postJson("/api/classes/{$gymClass->id}/book", ['member_id' => $m2->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('class');

    $this->actingAs($staff)
        ->postJson("/api/bookings/{$booking->id}/cancel")
        ->assertOk();

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
});

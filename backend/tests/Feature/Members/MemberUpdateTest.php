<?php

declare(strict_types=1);

use App\Enums\MemberStatus;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;

it('forbids trainer and member from editing members', function (UserRole $role): void {
    $actor = User::factory()->create(['role' => $role]);
    $member = Member::factory()->create();

    $this->actingAs($actor)->putJson("/api/members/{$member->id}", [])->assertForbidden();
})->with([UserRole::Trainer, UserRole::Member]);

it('allows admin and staff to edit member profile and transition status', function (UserRole $role): void {
    $actor = User::factory()->create(['role' => $role]);
    $member = Member::factory()->create(['status' => MemberStatus::Active]);

    $this->actingAs($actor)
        ->putJson("/api/members/{$member->id}", [
            'name' => 'Updated Member Name',
            'email' => $member->user->email,
            'phone' => '555-9999',
            'emergency_contact_name' => 'Updated Contact',
            'emergency_contact_phone' => '555-8888',
            'status' => 'frozen',
            'joined_at' => $member->joined_at->toDateString(),
            'notes' => 'Paused for travel',
        ])
        ->assertOk()
        ->assertJsonPath('member.status', 'frozen');

    $member->refresh();
    expect($member->user->name)->toBe('Updated Member Name')
        ->and($member->phone)->toBe('555-9999')
        ->and($member->emergency_contact_name)->toBe('Updated Contact')
        ->and($member->status)->toBe(MemberStatus::Frozen)
        ->and($member->notes)->toBe('Paused for travel');
})->with([UserRole::Admin, UserRole::Staff]);

it('rejects invalid status and another users email on member update', function (): void {
    $staff = User::factory()->staff()->create();
    $otherUser = User::factory()->member()->create(['email' => 'other@gym.test']);
    $member = Member::factory()->create();

    $this->actingAs($staff)
        ->putJson("/api/members/{$member->id}", [
            'name' => $member->user->name,
            'email' => $otherUser->email,
            'emergency_contact_name' => $member->emergency_contact_name,
            'emergency_contact_phone' => $member->emergency_contact_phone,
            'status' => 'invalid-status',
            'joined_at' => $member->joined_at->toDateString(),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'status']);
});

<?php

declare(strict_types=1);

use App\Enums\MemberStatus;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;

it('forbids trainer and member from creating members', function (UserRole $role): void {
    $actor = User::factory()->create(['role' => $role]);

    $this->actingAs($actor)->postJson('/api/members', [])->assertForbidden();
})->with([UserRole::Trainer, UserRole::Member]);

it('allows admin and staff to register a new member', function (UserRole $role): void {
    $actor = User::factory()->create(['role' => $role]);

    $email = "new-{$role->value}@gym.test";

    $response = $this->actingAs($actor)->postJson('/api/members', [
        'name' => 'Chris Member',
        'email' => $email,
        'phone' => '555-0123',
        'emergency_contact_name' => 'Alex Contact',
        'emergency_contact_phone' => '555-0199',
    ]);

    $member = Member::whereHas('user', fn ($q) => $q->where('email', $email))->first();

    expect($member)->not->toBeNull()
        ->and($member->member_code)->toMatch('/^MEM-[A-Z0-9]{6}$/')
        ->and($member->status)->toBe(MemberStatus::Active)
        ->and($member->user->role)->toBe(UserRole::Member);

    $response->assertCreated()
        ->assertJsonPath('member.id', $member->id);
})->with([UserRole::Admin, UserRole::Staff]);

it('validates duplicate email and required emergency contact fields', function (): void {
    $staff = User::factory()->staff()->create();
    User::factory()->member()->create(['email' => 'taken@gym.test']);

    $this->actingAs($staff)
        ->postJson('/api/members', [
            'name' => 'Duplicate',
            'email' => 'taken@gym.test',
            'emergency_contact_name' => '',
            'emergency_contact_phone' => '',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'emergency_contact_name', 'emergency_contact_phone']);
});

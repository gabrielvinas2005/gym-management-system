<?php

declare(strict_types=1);

use App\Enums\MemberStatus;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;

it('returns 401 for unauthenticated users on /api/members routes', function (): void {
    $member = Member::factory()->create();

    $this->getJson('/api/members')->assertUnauthorized();
    $this->getJson("/api/members/{$member->id}")->assertUnauthorized();
});

it('forbids member-role users from /api/members routes', function (): void {
    $memberRecord = Member::factory()->create();

    $this->actingAs($memberRecord->user)->getJson('/api/members')->assertForbidden();
    $this->actingAs($memberRecord->user)->getJson("/api/members/{$memberRecord->id}")->assertForbidden();
});

it('allows admin, staff, and trainer to view members index and show without sensitive fields', function (UserRole $role): void {
    $actor = User::factory()->create(['role' => $role]);
    $member = Member::factory()->create(['member_code' => 'MEM-777XYZ']);

    $this->actingAs($actor)
        ->getJson('/api/members')
        ->assertOk()
        ->assertJsonCount(1, 'members')
        ->assertJsonPath('members.0.member_code', 'MEM-777XYZ')
        ->assertJsonMissingPath('members.0.user.password');

    $this->actingAs($actor)
        ->getJson("/api/members/{$member->id}")
        ->assertOk()
        ->assertJsonPath('member.id', $member->id)
        ->assertJsonMissingPath('member.user.password');
})->with([UserRole::Admin, UserRole::Staff, UserRole::Trainer]);

it('filters members by search term and status', function (): void {
    $staff = User::factory()->staff()->create();

    $alice = Member::factory()->for(
        User::factory()->member()->create(['name' => 'Alice Active'])
    )->create(['status' => MemberStatus::Active, 'member_code' => 'MEM-AAA111']);

    $bob = Member::factory()->for(
        User::factory()->member()->create(['name' => 'Bob Frozen'])
    )->frozen()->create(['member_code' => 'MEM-BBB222']);

    $this->actingAs($staff)
        ->getJson('/api/members?search=MEM-AAA111')
        ->assertOk()
        ->assertJsonCount(1, 'members')
        ->assertJsonPath('members.0.id', $alice->id);

    $this->actingAs($staff)
        ->getJson('/api/members?status=frozen')
        ->assertOk()
        ->assertJsonCount(1, 'members')
        ->assertJsonPath('members.0.id', $bob->id);
});

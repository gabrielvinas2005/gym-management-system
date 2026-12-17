<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\AttendanceLog;
use App\Models\Member;
use App\Models\Subscription;
use App\Models\User;

it('forbids trainer and member from attendance routes', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->getJson('/api/attendance')->assertForbidden();
    $this->actingAs($user)->postJson('/api/attendance/check-in', [])->assertForbidden();
})->with([UserRole::Trainer, UserRole::Member]);

it('checks in an active member with active subscription and checks them out', function (): void {
    $staff = User::factory()->staff()->create();
    $member = Member::factory()->create(['member_code' => 'MEM-CHECK1']);
    Subscription::factory()->for($member)->create();

    $this->actingAs($staff)
        ->postJson('/api/attendance/check-in', ['member_code' => 'mem-check1'])
        ->assertCreated();

    $log = AttendanceLog::where('member_id', $member->id)->first();
    expect($log)->not->toBeNull()
        ->and($log->checked_out_at)->toBeNull();

    // Duplicate open check-in is rejected
    $this->actingAs($staff)
        ->postJson('/api/attendance/check-in', ['member_code' => 'MEM-CHECK1'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('member');

    $this->actingAs($staff)
        ->postJson("/api/attendance/{$log->id}/check-out")
        ->assertOk();

    expect($log->fresh()->checked_out_at)->not->toBeNull();
});

it('rejects check-in for members without an active subscription or frozen status', function (): void {
    $staff = User::factory()->staff()->create();
    Member::factory()->create(['member_code' => 'MEM-NOSUB1']);
    $frozen = Member::factory()->frozen()->create(['member_code' => 'MEM-FROZ1']);
    Subscription::factory()->for($frozen)->create();

    $this->actingAs($staff)
        ->postJson('/api/attendance/check-in', ['member_code' => 'MEM-NOSUB1'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('member');

    $this->actingAs($staff)
        ->postJson('/api/attendance/check-in', ['member_code' => 'MEM-FROZ1'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('member');
});

<?php

declare(strict_types=1);

use App\Enums\MemberStatus;
use App\Models\Member;
use App\Models\User;

it('defines active, frozen, and expired statuses', function (): void {
    expect(MemberStatus::Active->value)->toBe('active')
        ->and(MemberStatus::Frozen->value)->toBe('frozen')
        ->and(MemberStatus::Expired->value)->toBe('expired');
});

it('checks active state via Member::isActive()', function (): void {
    $active = Member::factory()->make(['status' => MemberStatus::Active]);
    $frozen = Member::factory()->make(['status' => MemberStatus::Frozen]);
    $expired = Member::factory()->make(['status' => MemberStatus::Expired]);

    expect($active->isActive())->toBeTrue()
        ->and($frozen->isActive())->toBeFalse()
        ->and($expired->isActive())->toBeFalse();
});

it('searches members by member_code, user name, or user email', function (): void {
    $user1 = User::factory()->member()->create(['name' => 'Alice Runner', 'email' => 'alice@gym.test']);
    $user2 = User::factory()->member()->create(['name' => 'Bob Lifter', 'email' => 'bob@gym.test']);

    $m1 = Member::factory()->for($user1)->create(['member_code' => 'MEM-111AAA']);
    $m2 = Member::factory()->for($user2)->create(['member_code' => 'MEM-222BBB']);

    expect(Member::search('Alice')->pluck('id')->all())->toBe([$m1->id])
        ->and(Member::search('bob@gym.test')->pluck('id')->all())->toBe([$m2->id])
        ->and(Member::search('MEM-111AAA')->pluck('id')->all())->toBe([$m1->id]);
});

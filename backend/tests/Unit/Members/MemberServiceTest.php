<?php

declare(strict_types=1);

use App\Enums\MemberStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\MemberService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;

it('provisions a member user and member profile with auto-generated member_code', function (): void {
    $service = app(MemberService::class);

    $member = $service->createMember([
        'name' => 'Jane Doe',
        'email' => 'jane@gym.test',
        'password' => 'secret1234',
        'phone' => '555-0100',
        'emergency_contact_name' => 'John Doe',
        'emergency_contact_phone' => '555-0199',
    ]);

    expect($member->exists)->toBeTrue()
        ->and($member->member_code)->toMatch('/^MEM-[A-Z0-9]{6}$/')
        ->and($member->status)->toBe(MemberStatus::Active)
        ->and($member->user->role)->toBe(UserRole::Member)
        ->and($member->user->is_active)->toBeTrue()
        ->and(Hash::check('secret1234', $member->user->password))->toBeTrue();
});

it('rolls back user creation if member creation fails', function (): void {
    $service = app(MemberService::class);

    expect(fn () => $service->createMember([
        'name' => 'Broken Member',
        'email' => 'broken@gym.test',
        // missing required emergency_contact_name causes NOT NULL DB failure
        'emergency_contact_phone' => '555-0199',
    ]))->toThrow(QueryException::class);

    expect(User::where('email', 'broken@gym.test')->exists())->toBeFalse();
});

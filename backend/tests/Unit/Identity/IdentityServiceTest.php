<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use App\Services\IdentityService;
use Illuminate\Support\Facades\Hash;

it('provisions a member user with an explicit password', function (): void {
    $service = new IdentityService;

    $user = $service->provisionMemberUser('Mia Member', 'mia@gym.test', 'member-secret');

    expect($user)->toBeInstanceOf(User::class)
        ->and($user->exists)->toBeTrue()
        ->and($user->name)->toBe('Mia Member')
        ->and($user->email)->toBe('mia@gym.test')
        ->and($user->role)->toBe(UserRole::Member)
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('member-secret', $user->password))->toBeTrue();
});

it('provisions a member user with a generated temporary password when password is null', function (): void {
    $service = new IdentityService;

    $user = $service->provisionMemberUser('Bob Member', 'bob@gym.test');

    expect($user->exists)->toBeTrue()
        ->and($user->role)->toBe(UserRole::Member)
        ->and($user->is_active)->toBeTrue()
        ->and($user->password)->not->toBeEmpty();
});

<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;

it('defines all four identity roles', function (): void {
    expect(UserRole::Admin->value)->toBe('admin')
        ->and(UserRole::Staff->value)->toBe('staff')
        ->and(UserRole::Trainer->value)->toBe('trainer')
        ->and(UserRole::Member->value)->toBe('member');
});

it('identifies staff-side roles', function (): void {
    expect(UserRole::Admin->isStaffSide())->toBeTrue()
        ->and(UserRole::Staff->isStaffSide())->toBeTrue()
        ->and(UserRole::Trainer->isStaffSide())->toBeTrue()
        ->and(UserRole::Member->isStaffSide())->toBeFalse();
});

it('checks user roles via User::hasRole with enum or string', function (): void {
    $staff = new User(['role' => UserRole::Staff]);

    expect($staff->hasRole(UserRole::Staff))->toBeTrue()
        ->and($staff->hasRole('staff'))->toBeTrue()
        ->and($staff->hasRole(UserRole::Admin, UserRole::Staff))->toBeTrue()
        ->and($staff->hasRole('admin', 'trainer'))->toBeFalse()
        ->and($staff->hasRole(UserRole::Member))->toBeFalse();
});

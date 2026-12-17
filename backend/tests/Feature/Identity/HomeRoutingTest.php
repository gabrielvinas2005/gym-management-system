<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;

it('returns dashboard JSON for staff-side roles', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonStructure(['kpis', 'upcomingClasses']);
})->with([UserRole::Admin, UserRole::Staff, UserRole::Trainer]);

it('forbids members from accessing /api/dashboard', function (): void {
    $member = User::factory()->member()->create();

    $this->actingAs($member)->getJson('/api/dashboard')->assertForbidden();
});

it('returns portal JSON for members and forbids staff-side roles', function (): void {
    $member = User::factory()->member()->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($member)
        ->getJson('/api/portal')
        ->assertOk()
        ->assertJsonStructure(['member', 'activeSubscription', 'payments', 'upcomingClasses', 'attendanceLogs']);

    $this->actingAs($staff)->getJson('/api/portal')->assertForbidden();
});

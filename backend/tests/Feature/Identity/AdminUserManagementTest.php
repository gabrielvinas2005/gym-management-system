<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;

it('forbids non-admin roles from accessing /api/admin/users', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->getJson('/api/admin/users')->assertForbidden();
    $this->actingAs($user)->postJson('/api/admin/users', [])->assertForbidden();
})->with([UserRole::Member, UserRole::Staff, UserRole::Trainer]);

it('allows admin to list staff and trainer accounts without exposing password', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create(['name' => 'Sam Staff']);
    $trainer = User::factory()->trainer()->create(['name' => 'Tina Trainer']);
    User::factory()->member()->create(['name' => 'Mia Member']);

    $response = $this->actingAs($admin)
        ->getJson('/api/admin/users')
        ->assertOk()
        ->assertJsonCount(2, 'users')
        ->assertJsonMissingPath('users.0.password')
        ->assertJsonMissingPath('users.0.remember_token');

    $ids = collect($response->json('users'))->pluck('id')->all();
    expect($ids)->toContain($staff->id, $trainer->id);
});

it('allows admin to create a staff or trainer account', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->postJson('/api/admin/users', [
        'name' => 'New Trainer',
        'email' => 'trainer@gym.test',
        'role' => 'trainer',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertCreated()
        ->assertJsonPath('user.email', 'trainer@gym.test');

    $created = User::where('email', 'trainer@gym.test')->first();
    expect($created)->not->toBeNull()
        ->and($created->role)->toBe(UserRole::Trainer)
        ->and($created->is_active)->toBeTrue();
});

it('validates role and email when admin creates a user', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->postJson('/api/admin/users', [
            'name' => 'Bad Role',
            'email' => 'bad@gym.test',
            'role' => 'admin',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('role');
});

it('allows admin to edit and deactivate a staff or trainer account', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create(['name' => 'Old Name', 'is_active' => true]);

    $this->actingAs($admin)
        ->getJson("/api/admin/users/{$staff->id}")
        ->assertOk()
        ->assertJsonPath('user.id', $staff->id);

    $this->actingAs($admin)
        ->putJson("/api/admin/users/{$staff->id}", [
            'name' => 'Updated Staff',
            'email' => $staff->email,
            'role' => 'trainer',
            'is_active' => false,
        ])
        ->assertOk()
        ->assertJsonPath('user.name', 'Updated Staff');

    $staff->refresh();
    expect($staff->name)->toBe('Updated Staff')
        ->and($staff->role)->toBe(UserRole::Trainer)
        ->and($staff->is_active)->toBeFalse();
});

<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

it('allows an authenticated user to update their profile name and password', function (): void {
    $user = User::factory()->member()->create([
        'name' => 'Old Name',
        'password' => 'old-password',
    ]);

    $this->actingAs($user)
        ->putJson('/api/profile', [
            'name' => 'New Name',
            'current_password' => 'old-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
        ->assertOk()
        ->assertJsonPath('user.name', 'New Name');

    $user->refresh();
    expect($user->name)->toBe('New Name')
        ->and(Hash::check('new-password-123', $user->password))->toBeTrue();
});

it('rejects password update when current_password is wrong', function (): void {
    $user = User::factory()->staff()->create([
        'password' => 'old-password',
    ]);

    $this->actingAs($user)
        ->putJson('/api/profile', [
            'name' => $user->name,
            'current_password' => 'wrong-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('current_password');
});

it('sends a password reset link', function (): void {
    $user = User::factory()->member()->create();

    $this->postJson('/api/forgot-password', ['email' => $user->email])
        ->assertOk()
        ->assertJsonStructure(['status']);
});

it('resets password with a valid token', function (): void {
    $user = User::factory()->member()->create([
        'password' => 'old-password',
    ]);

    $token = Password::createToken($user);

    $this->postJson('/api/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'brand-new-password',
        'password_confirmation' => 'brand-new-password',
    ])->assertOk()
        ->assertJsonStructure(['status']);

    $user->refresh();
    expect(Hash::check('brand-new-password', $user->password))->toBeTrue();
});

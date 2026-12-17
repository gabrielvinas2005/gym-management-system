<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;

it('returns 401 for unauthenticated requests to protected API endpoints', function (string $uri): void {
    $this->getJson($uri)->assertUnauthorized();
})->with(['/api/user', '/api/dashboard', '/api/portal', '/api/admin/users']);

it('returns the authenticated user from /api/user without sensitive fields', function (): void {
    $user = User::factory()->staff()->create();

    $this->actingAs($user)
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.role', 'staff')
        ->assertJsonMissingPath('user.password')
        ->assertJsonMissingPath('user.remember_token');
});

it('returns /dashboard redirect_to for staff-side roles on login and regenerates session', function (UserRole $role): void {
    $user = User::factory()->create([
        'role' => $role,
        'password' => 'secret-pass',
    ]);

    $response = $this->withHeader('Referer', 'http://localhost:5173')
        ->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'secret-pass',
        ]);

    $response->assertOk()
        ->assertJsonPath('redirect_to', '/dashboard')
        ->assertJsonPath('user.id', $user->id);
    $this->assertAuthenticatedAs($user);
})->with([UserRole::Admin, UserRole::Staff, UserRole::Trainer]);

it('returns /portal redirect_to for members on login', function (): void {
    $member = User::factory()->member()->create([
        'password' => 'secret-pass',
    ]);

    $response = $this->withHeader('Referer', 'http://localhost:5173')
        ->postJson('/api/login', [
            'email' => $member->email,
            'password' => 'secret-pass',
        ]);

    $response->assertOk()
        ->assertJsonPath('redirect_to', '/portal')
        ->assertJsonPath('user.id', $member->id);
    $this->assertAuthenticatedAs($member);
});

it('rejects invalid credentials with 422 validation error', function (): void {
    $user = User::factory()->staff()->create([
        'password' => 'secret-pass',
    ]);

    $response = $this->withHeader('Referer', 'http://localhost:5173')
        ->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-pass',
        ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors('email');
    $this->assertGuest();
});

it('rejects deactivated users with a 422 validation error', function (): void {
    $inactive = User::factory()->staff()->inactive()->create([
        'password' => 'secret-pass',
    ]);

    $response = $this->withHeader('Referer', 'http://localhost:5173')
        ->postJson('/api/login', [
            'email' => $inactive->email,
            'password' => 'secret-pass',
        ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors('email');
    $this->assertGuest();
});

it('logs out authenticated users and invalidates session', function (): void {
    $user = User::factory()->staff()->create();

    $response = $this->actingAs($user)
        ->withHeader('Referer', 'http://localhost:5173')
        ->postJson('/api/logout');

    $response->assertOk()
        ->assertJsonPath('message', 'Signed out.');
    $this->assertGuest();
});

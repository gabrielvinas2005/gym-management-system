<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::middleware(['api', 'auth:sanctum', 'role:admin,staff'])->get('/api/_test/staff-only', function () {
        return response()->json(['ok' => true]);
    });
});

it('allows users with matching role', function (): void {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($admin)->getJson('/api/_test/staff-only')->assertOk();
    $this->actingAs($staff)->getJson('/api/_test/staff-only')->assertOk();
});

it('returns 403 when authenticated user lacks required role', function (): void {
    $member = User::factory()->member()->create();
    $trainer = User::factory()->trainer()->create();

    $this->actingAs($member)->getJson('/api/_test/staff-only')->assertForbidden();
    $this->actingAs($trainer)->getJson('/api/_test/staff-only')->assertForbidden();
});

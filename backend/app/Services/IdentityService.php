<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Str;

class IdentityService
{
    public function provisionMemberUser(string $name, string $email, ?string $password = null): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password ?? Str::password(16),
            'role' => UserRole::Member,
            'is_active' => true,
        ]);
    }
}

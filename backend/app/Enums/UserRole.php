<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Staff = 'staff';
    case Trainer = 'trainer';
    case Member = 'member';

    public function isStaffSide(): bool
    {
        return in_array($this, [self::Admin, self::Staff, self::Trainer], true);
    }

    public function homeRoute(): string
    {
        return $this->isStaffSide() ? '/dashboard' : '/portal';
    }
}

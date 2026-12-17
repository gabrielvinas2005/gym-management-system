<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MemberStatus;
use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MemberService
{
    public function __construct(private readonly IdentityService $identityService) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createMember(array $data): Member
    {
        return DB::transaction(function () use ($data): Member {
            $user = $this->identityService->provisionMemberUser(
                name: (string) $data['name'],
                email: (string) $data['email'],
                password: isset($data['password']) && $data['password'] !== '' ? (string) $data['password'] : null,
            );

            $member = Member::create([
                'user_id' => $user->id,
                'member_code' => $this->generateUniqueCode(),
                'phone' => $data['phone'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'address' => $data['address'] ?? null,
                'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                'status' => $data['status'] ?? MemberStatus::Active,
                'joined_at' => $data['joined_at'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);

            return $member->load('user');
        });
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = 'MEM-'.Str::upper(Str::random(6));
        } while (Member::where('member_code', $code)->exists());

        return $code;
    }
}

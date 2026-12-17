<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Http\Controllers\Controller;
use App\Http\Requests\Members\StoreMemberRequest;
use App\Http\Requests\Members\UpdateMemberRequest;
use App\Models\Member;
use App\Services\MemberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberController extends Controller
{
    public function __construct(private readonly MemberService $memberService) {}

    public function index(Request $request): JsonResponse
    {
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        $members = Member::query()
            ->with('user:id,name,email')
            ->search($search)
            ->withStatus($status)
            ->orderByDesc('id')
            ->get()
            ->map(fn (Member $member): array => $this->serializeMember($member));

        return response()->json([
            'members' => $members,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(StoreMemberRequest $request): JsonResponse
    {
        $member = $this->memberService->createMember($request->validated());
        $member->load('user:id,name,email');

        return response()->json([
            'message' => "Member {$member->member_code} registered.",
            'member' => $this->serializeMember($member),
        ], 201);
    }

    public function show(Member $member): JsonResponse
    {
        $member->load('user:id,name,email');

        return response()->json([
            'member' => $this->serializeMember($member),
        ]);
    }

    public function update(UpdateMemberRequest $request, Member $member): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($member, $validated): void {
            $member->user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);

            $member->update([
                'phone' => $validated['phone'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'address' => $validated['address'] ?? null,
                'emergency_contact_name' => $validated['emergency_contact_name'],
                'emergency_contact_phone' => $validated['emergency_contact_phone'],
                'status' => $validated['status'],
                'joined_at' => $validated['joined_at'],
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        $member->refresh()->load('user:id,name,email');

        return response()->json([
            'message' => 'Member profile updated.',
            'member' => $this->serializeMember($member),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMember(Member $member): array
    {
        return [
            'id' => $member->id,
            'user_id' => $member->user_id,
            'member_code' => $member->member_code,
            'phone' => $member->phone,
            'date_of_birth' => $member->date_of_birth?->toDateString(),
            'address' => $member->address,
            'emergency_contact_name' => $member->emergency_contact_name,
            'emergency_contact_phone' => $member->emergency_contact_phone,
            'status' => $member->status->value,
            'joined_at' => $member->joined_at->toDateString(),
            'notes' => $member->notes,
            'user' => [
                'id' => $member->user->id,
                'name' => $member->user->name,
                'email' => $member->user->email,
            ],
        ];
    }
}

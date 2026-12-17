<?php

declare(strict_types=1);

namespace App\Http\Controllers\Memberships;

use App\Http\Controllers\Controller;
use App\Http\Requests\Memberships\StorePlanRequest;
use App\Models\MembershipPlan;
use Illuminate\Http\JsonResponse;

class MembershipPlanController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'plans' => MembershipPlan::query()->orderBy('duration_days')->get(),
        ]);
    }

    public function store(StorePlanRequest $request): JsonResponse
    {
        $plan = MembershipPlan::create($request->validated());

        return response()->json([
            'message' => 'Membership plan created.',
            'plan' => $plan,
        ], 201);
    }

    public function update(StorePlanRequest $request, MembershipPlan $membershipPlan): JsonResponse
    {
        $membershipPlan->update($request->validated());

        return response()->json([
            'message' => 'Membership plan updated.',
            'plan' => $membershipPlan->fresh(),
        ]);
    }
}

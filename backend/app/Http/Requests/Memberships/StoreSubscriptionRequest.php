<?php

declare(strict_types=1);

namespace App\Http\Requests\Memberships;

use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Admin, UserRole::Staff) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', Rule::exists('members', 'id')],
            'membership_plan_id' => ['required', 'integer', Rule::exists('membership_plans', 'id')],
            'starts_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'record_payment' => ['sometimes', 'boolean'],
            'amount_cents' => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['nullable', 'string', Rule::enum(PaymentMethod::class)],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ];
    }
}

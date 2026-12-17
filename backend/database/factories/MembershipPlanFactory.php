<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MembershipPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipPlan>
 */
class MembershipPlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Monthly Standard', 'Quarterly Pro', 'Annual All-Access']),
            'description' => fake()->sentence(),
            'duration_days' => 30,
            'price_cents' => 4900,
            'is_active' => true,
        ];
    }
}

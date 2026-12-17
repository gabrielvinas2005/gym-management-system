<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\GymClassStatus;
use App\Models\GymClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GymClass>
 */
class GymClassFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->randomElement(['Morning HIIT', 'Power Yoga', 'Spin Cycle', 'Strength 101']),
            'description' => fake()->sentence(),
            'trainer_id' => User::factory()->trainer(),
            'starts_at' => now()->addDay()->setTime(9, 0),
            'duration_minutes' => 60,
            'capacity' => 15,
            'location' => 'Studio A',
            'status' => GymClassStatus::Scheduled,
        ];
    }
}

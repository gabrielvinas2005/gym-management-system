<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\GymClassStatus;
use App\Enums\PaymentMethod;
use App\Models\GymClass;
use App\Models\MembershipPlan;
use App\Models\User;
use App\Services\MemberService;
use App\Services\MembershipService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(MemberService $memberService, MembershipService $membershipService): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Fitness King Admin',
            'email' => 'admin@gym.test',
        ]);

        User::factory()->staff()->create([
            'name' => 'Front Desk Staff',
            'email' => 'staff@gym.test',
        ]);

        $trainer = User::factory()->trainer()->create([
            'name' => 'Coach Tina',
            'email' => 'trainer@gym.test',
        ]);

        $monthlyPlan = MembershipPlan::create([
            'name' => 'Monthly Regular',
            'description' => 'Full gym floor access at Fitness King Moonwalk (Mon–Sun).',
            'duration_days' => 30,
            'price_cents' => 100000,
            'is_active' => true,
        ]);

        MembershipPlan::create([
            'name' => '2-Month Anniversary Promo',
            'description' => '15th Year Anniversary Promo: ₱1,500 for 2 months (regular ₱2,000).',
            'duration_days' => 60,
            'price_cents' => 150000,
            'is_active' => true,
        ]);

        MembershipPlan::create([
            'name' => '2-Month Standard',
            'description' => 'Standard 60-day gym membership.',
            'duration_days' => 60,
            'price_cents' => 200000,
            'is_active' => true,
        ]);

        $member = $memberService->createMember([
            'name' => 'Mia Member',
            'email' => 'member@gym.test',
            'password' => 'password',
            'phone' => '0917 510 1600',
            'emergency_contact_name' => 'Pat Member',
            'emergency_contact_phone' => '0917 000 0000',
        ]);

        $membershipService->subscribe(
            member: $member,
            plan: $monthlyPlan,
            paymentData: [
                'amount_cents' => $monthlyPlan->price_cents,
                'payment_method' => PaymentMethod::Cash->value,
                'reference_number' => 'FK-SEED-001',
            ],
            recordedBy: $admin,
        );

        GymClass::create([
            'title' => 'Boxing Training',
            'description' => 'Train, sweat, and improve — Tue / Thu / Sat 8:00 AM–12:00 NN.',
            'trainer_id' => $trainer->id,
            'starts_at' => now()->next('Tuesday')->setTime(8, 0),
            'duration_minutes' => 60,
            'capacity' => 15,
            'location' => 'Boxing Area · Moonwalk',
            'status' => GymClassStatus::Scheduled,
        ]);
    }
}

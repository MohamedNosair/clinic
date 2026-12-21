<?php

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Clinic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Clinic>
 */
class ClinicFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'عيادة '.fake()->lastName(),
            'address' => 'القاهرة',
            'phone' => '02'.fake()->numerify('########'),
            'subscription_status' => SubscriptionStatus::Active,
            'subscription_ends_at' => now()->addMonth()->toDateString(),
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['subscription_status' => SubscriptionStatus::Suspended]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['subscription_status' => SubscriptionStatus::Pending, 'subscription_ends_at' => null]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['subscription_ends_at' => now()->subDays(2)->toDateString()]);
    }
}

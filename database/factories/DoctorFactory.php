<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Doctor>
 */
class DoctorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'name' => 'د. '.fake()->firstName(),
            'specialty' => fake()->randomElement(['باطنة', 'أطفال', 'أسنان', 'جلدية', 'عظام']),
            'room' => (string) fake()->numberBetween(1, 9),
            'consultation_fee' => 400,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}

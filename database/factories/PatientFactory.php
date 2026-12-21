<?php

namespace Database\Factories;

use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'doctor_id' => Doctor::factory(),
            // Always the doctor's own clinic.
            'clinic_id' => fn (array $attributes) => Doctor::query()->whereKey((int) $attributes['doctor_id'])->value('clinic_id'),
            'file_number' => 'P-'.fake()->unique()->numerify('9####'),
            'name' => fake()->name(),
            'phone' => '010'.fake()->numerify('########'),
            'gender' => fake()->randomElement(['male', 'female']),
            'birth_date' => fake()->date(max: '-2 years'),
        ];
    }
}

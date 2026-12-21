<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'doctor_id' => fn (array $attributes) => Patient::query()->whereKey((int) $attributes['patient_id'])->value('doctor_id'),
            'clinic_id' => fn (array $attributes) => Patient::query()->whereKey((int) $attributes['patient_id'])->value('clinic_id'),
            'scheduled_at' => now()->addHour()->startOfHour(),
            'duration_minutes' => 20,
            'type' => AppointmentType::NewVisit,
            'status' => AppointmentStatus::Scheduled,
            'fee' => 400,
        ];
    }
}

<?php

namespace Tests\Concerns;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;

trait BuildsClinics
{
    /**
     * A clinic with a manager (not a doctor) and the given number of doctors.
     *
     * @return array{clinic: Clinic, manager: User, doctors: list<User>}
     */
    protected function clinicWithDoctors(int $doctors = 2, ?Clinic $clinic = null): array
    {
        $clinic ??= Clinic::factory()->create();
        $manager = User::factory()->manager($clinic)->create();
        $users = [];

        for ($i = 0; $i < $doctors; $i++) {
            $users[] = User::factory()->forClinic($clinic)->create();
        }

        return ['clinic' => $clinic, 'manager' => $manager, 'doctors' => $users];
    }

    protected function patientOf(User $doctor, array $attributes = []): Patient
    {
        /** @var Doctor $profile */
        $profile = $doctor->doctor;

        return Patient::factory()->create(['doctor_id' => $profile->id, ...$attributes]);
    }

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }
}

<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'role' => UserRole::Doctor,
            'clinic_id' => Clinic::factory(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Doctor accounts get an active doctor profile in their clinic.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            if ($user->isDoctor() && $user->clinic_id && ! $user->doctor()->exists()) {
                Doctor::factory()->for($user)->create(['name' => $user->name, 'clinic_id' => $user->clinic_id]);
            }
        });
    }

    /**
     * The platform admin: no clinic.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Admin,
            'clinic_id' => null,
        ]);
    }

    /**
     * A clinic manager (not a doctor unless given a doctor profile).
     */
    public function manager(?Clinic $clinic = null): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Manager,
            'clinic_id' => $clinic->id ?? Clinic::factory(),
        ]);
    }

    public function forClinic(Clinic $clinic): static
    {
        return $this->state(fn (array $attributes) => ['clinic_id' => $clinic->id]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}

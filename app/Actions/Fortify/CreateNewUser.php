<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Self sign-up is a clinic subscription request: it creates a pending
 * clinic and its manager account. The platform admin activates it.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'clinic_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            // Filled in when the manager is also the clinic's doctor.
            'specialty' => ['nullable', 'string', 'max:60'],
        ], attributes: [
            'clinic_name' => 'اسم العيادة',
            'specialty' => 'التخصص',
            'phone' => 'رقم الهاتف',
        ])->validate();

        return DB::transaction(function () use ($input) {
            $clinic = Clinic::create([
                'name' => $input['clinic_name'],
                'phone' => $input['phone'] ?? null,
                'subscription_status' => SubscriptionStatus::Pending,
            ]);

            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
                'role' => UserRole::Manager,
                'clinic_id' => $clinic->id,
            ]);

            if (filled($input['specialty'] ?? null)) {
                $user->doctor()->create([
                    'clinic_id' => $clinic->id,
                    'name' => $input['name'],
                    'specialty' => $input['specialty'],
                    'phone' => $input['phone'] ?? null,
                    'room' => '1',
                ]);
            }

            return $user;
        });
    }
}

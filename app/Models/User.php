<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property UserRole $role
 * @property int|null $clinic_id
 * @property-read Clinic|null $clinic
 * @property-read Doctor|null $doctor
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'role', 'clinic_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'role' => UserRole::class,
        ];
    }

    /**
     * @return BelongsTo<Clinic, $this>
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * The doctor profile behind this account. Doctors always have one; a
     * clinic manager has one when they also see patients (a one-doctor clinic).
     *
     * @return HasOne<Doctor, $this>
     */
    public function doctor(): HasOne
    {
        return $this->hasOne(Doctor::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isManager(): bool
    {
        return $this->role === UserRole::Manager;
    }

    public function isDoctor(): bool
    {
        return $this->role === UserRole::Doctor;
    }

    /**
     * Managers and doctors work inside a clinic; the admin does not.
     */
    public function belongsToClinic(): bool
    {
        return ! $this->isAdmin() && $this->clinic_id !== null;
    }

    public function canUseSystem(): bool
    {
        return $this->blockedReason() === null;
    }

    /**
     * Why this account cannot sign in (null if it can): the clinic's
     * subscription first, then the manager switching a doctor off.
     */
    public function blockedReason(): ?string
    {
        if ($this->isAdmin()) {
            return null;
        }

        if ($this->clinic === null) {
            return 'هذا الحساب غير مرتبط بعيادة.';
        }

        if ($reason = $this->clinic->blockedReason()) {
            return $reason;
        }

        if ($this->isDoctor() && ($this->doctor === null || ! $this->doctor->is_active)) {
            return 'تم إيقاف حسابك من إدارة العيادة.';
        }

        return null;
    }
}

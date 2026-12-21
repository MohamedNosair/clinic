<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Database\Factories\ClinicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The tenant. Its subscription decides whether anyone in it can sign in.
 *
 * @property int $id
 * @property string $name
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $hours
 * @property SubscriptionStatus $subscription_status
 * @property CarbonImmutable|null $subscription_ends_at
 * @property-read User|null $manager
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'address', 'phone', 'hours', 'subscription_status', 'subscription_ends_at'])]
class Clinic extends Model
{
    /** @use HasFactory<ClinicFactory> */
    use HasFactory;

    public const EXPIRING_SOON_DAYS = 14;

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasOne<User, $this>
     */
    public function manager(): HasOne
    {
        return $this->hasOne(User::class)->where('role', UserRole::Manager)->oldestOfMany();
    }

    /**
     * @return HasMany<Doctor, $this>
     */
    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }

    /**
     * @return HasMany<Patient, $this>
     */
    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * @return HasMany<SubscriptionPayment, $this>
     */
    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function hasActiveSubscription(): bool
    {
        return $this->subscriptionState() === 'active';
    }

    /**
     * Effective state, folding an elapsed end date into "expired".
     *
     * @return 'active'|'expired'|'suspended'|'pending'
     */
    public function subscriptionState(): string
    {
        return match ($this->subscription_status) {
            SubscriptionStatus::Pending => 'pending',
            SubscriptionStatus::Suspended => 'suspended',
            SubscriptionStatus::Active => $this->subscription_ends_at !== null
                && $this->subscription_ends_at->endOfDay()->isPast() ? 'expired' : 'active',
        };
    }

    /**
     * Days left on an active subscription (null when open-ended or inactive).
     */
    public function subscriptionDaysLeft(): ?int
    {
        if (! $this->hasActiveSubscription() || $this->subscription_ends_at === null) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->subscription_ends_at->startOfDay());
    }

    public function isExpiringSoon(): bool
    {
        $days = $this->subscriptionDaysLeft();

        return $days !== null && $days <= self::EXPIRING_SOON_DAYS;
    }

    /**
     * Why nobody in this clinic can sign in (null if they can).
     */
    public function blockedReason(): ?string
    {
        return match ($this->subscriptionState()) {
            'active' => null,
            'pending' => 'اشتراك العيادة بانتظار التفعيل من إدارة المنصة.',
            'suspended' => 'تم إيقاف اشتراك العيادة. تواصل مع إدارة المنصة لإعادة التفعيل.',
            'expired' => 'انتهى اشتراك العيادة بتاريخ '.$this->subscription_ends_at?->format('Y/m/d').'. تواصل مع إدارة المنصة للتجديد.',
        };
    }

    /**
     * @return array{state: string, label: string, endsAt: string|null, daysLeft: int|null}
     */
    public function subscriptionSummary(): array
    {
        $state = $this->subscriptionState();

        return [
            'state' => $state,
            'label' => match ($state) {
                'active' => 'مفعّل',
                'expired' => 'منتهي',
                'suspended' => 'موقوف',
                'pending' => 'بانتظار التفعيل',
            },
            'endsAt' => $this->subscription_ends_at?->toDateString(),
            'daysLeft' => $this->subscriptionDaysLeft(),
        ];
    }

    protected function casts(): array
    {
        return [
            'subscription_status' => SubscriptionStatus::class,
            'subscription_ends_at' => 'date',
        ];
    }
}

<?php

namespace App\Enums;

enum UserRole: string
{
    /** Runs the platform: adds clinics and switches their subscriptions. */
    case Admin = 'admin';
    /** Runs one clinic: adds its doctors and sees all of its data. */
    case Manager = 'manager';
    /** Sees only their own patients, appointments and prescriptions. */
    case Doctor = 'doctor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'مدير المنصة',
            self::Manager => 'مدير العيادة',
            self::Doctor => 'طبيب',
        };
    }
}

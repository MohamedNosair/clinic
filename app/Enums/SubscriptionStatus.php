<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    /** Signed up, waiting for the admin to activate. */
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'بانتظار التفعيل',
            self::Active => 'مفعّل',
            self::Suspended => 'موقوف',
        };
    }
}

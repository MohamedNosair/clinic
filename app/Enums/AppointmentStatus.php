<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Scheduled = 'scheduled';
    case CheckedIn = 'checked_in';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'محجوز',
            self::CheckedIn => 'في الانتظار',
            self::InProgress => 'في الكشف',
            self::Completed => 'تم الكشف',
            self::Cancelled => 'ملغي',
            self::NoShow => 'لم يحضر',
        };
    }

    /**
     * The statuses this one may move to from the front desk.
     *
     * @return list<self>
     */
    public function nextAllowed(): array
    {
        return match ($this) {
            self::Scheduled => [self::CheckedIn, self::Cancelled, self::NoShow],
            self::CheckedIn => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Completed],
            default => [],
        };
    }

    public function canMoveTo(self $next): bool
    {
        return in_array($next, $this->nextAllowed(), true);
    }
}

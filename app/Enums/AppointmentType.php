<?php

namespace App\Enums;

enum AppointmentType: string
{
    case NewVisit = 'new';
    case FollowUp = 'follow_up';
    case Consultation = 'consultation';
    case Procedure = 'procedure';

    public function label(): string
    {
        return match ($this) {
            self::NewVisit => 'كشف جديد',
            self::FollowUp => 'متابعة',
            self::Consultation => 'استشارة',
            self::Procedure => 'إجراء',
        };
    }
}

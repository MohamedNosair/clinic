<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;

/**
 * Shared rule for medical records: a clinic manager may see and change
 * everything in their clinic, a doctor only their own rows, and nobody
 * anything from another clinic.
 */
abstract class ClinicRecordPolicy
{
    public function view(User $user, Patient|Appointment|MedicalRecord|Prescription $model): bool
    {
        return $model->isVisibleTo($user);
    }

    public function update(User $user, Patient|Appointment|MedicalRecord|Prescription $model): bool
    {
        return $model->isVisibleTo($user);
    }

    public function delete(User $user, Patient|Appointment|MedicalRecord|Prescription $model): bool
    {
        return $model->isVisibleTo($user);
    }
}

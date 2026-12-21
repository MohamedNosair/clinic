<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $patient_id
 * @property int $doctor_id
 * @property int|null $appointment_id
 * @property CarbonImmutable $visit_date
 * @property string|null $complaint
 * @property string $diagnosis
 * @property string|null $treatment
 * @property string|null $notes
 * @property string|null $blood_pressure
 * @property string|null $weight_kg
 * @property string|null $temperature_c
 * @property CarbonImmutable|null $follow_up_on
 * @property-read Patient $patient
 * @property-read Doctor $doctor
 * @property-read Clinic $clinic
 * @property-read Prescription|null $prescription
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'clinic_id', 'patient_id', 'doctor_id', 'appointment_id', 'visit_date', 'complaint', 'diagnosis', 'treatment',
    'notes', 'blood_pressure', 'weight_kg', 'temperature_c', 'follow_up_on',
])]
class MedicalRecord extends Model
{
    use BelongsToClinic;

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * @return HasOne<Prescription, $this>
     */
    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class);
    }

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'follow_up_on' => 'date',
            'weight_kg' => 'decimal:1',
            'temperature_c' => 'decimal:1',
        ];
    }
}

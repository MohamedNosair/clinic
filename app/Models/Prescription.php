<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $medical_record_id
 * @property int $patient_id
 * @property int $doctor_id
 * @property string $code
 * @property array<int, array{name: string, dose: string|null, frequency: string|null, duration: string|null}> $items
 * @property string|null $instructions
 * @property-read MedicalRecord $medicalRecord
 * @property-read Patient $patient
 * @property-read Doctor $doctor
 * @property-read Clinic $clinic
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['clinic_id', 'medical_record_id', 'patient_id', 'doctor_id', 'code', 'items', 'instructions'])]
class Prescription extends Model
{
    use BelongsToClinic;

    /**
     * @return BelongsTo<MedicalRecord, $this>
     */
    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }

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
     * Prescription numbers run per clinic: RX-000001, RX-000002, ...
     */
    public static function nextCode(int $clinicId): string
    {
        $count = static::query()->where('clinic_id', $clinicId)->count();

        do {
            $code = sprintf('RX-%06d', ++$count);
        } while (static::query()->where('clinic_id', $clinicId)->where('code', $code)->exists());

        return $code;
    }

    protected function casts(): array
    {
        return [
            'items' => 'array',
        ];
    }
}

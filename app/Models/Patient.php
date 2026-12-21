<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Carbon\CarbonImmutable;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $doctor_id
 * @property string $file_number
 * @property string $name
 * @property string|null $phone
 * @property 'male'|'female' $gender
 * @property CarbonImmutable|null $birth_date
 * @property string|null $blood_type
 * @property string|null $allergies
 * @property string|null $chronic_conditions
 * @property string|null $notes
 * @property-read Doctor $doctor
 * @property-read Clinic $clinic
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['clinic_id', 'doctor_id', 'file_number', 'name', 'phone', 'gender', 'birth_date', 'blood_type', 'allergies', 'chronic_conditions', 'notes'])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use BelongsToClinic, HasFactory;

    /**
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * @return HasMany<MedicalRecord, $this>
     */
    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }

    /**
     * File numbers run per clinic: P-01001, P-01002, ...
     */
    public static function nextFileNumber(int $clinicId): string
    {
        $count = static::query()->where('clinic_id', $clinicId)->count();

        do {
            $number = sprintf('P-%05d', 1001 + $count++);
        } while (static::query()->where('clinic_id', $clinicId)->where('file_number', $number)->exists());

        return $number;
    }

    public function age(): ?int
    {
        return $this->birth_date ? (int) $this->birth_date->diffInYears(now()) : null;
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }
}

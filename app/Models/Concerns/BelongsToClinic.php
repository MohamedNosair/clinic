<?php

namespace App\Models\Concerns;

use App\Models\Clinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Medical rows (clinic_id + doctor_id). Who sees what:
 * - clinic manager: every row of their own clinic;
 * - doctor: only their own rows, inside their clinic;
 * - platform admin: none (they manage clinics, not patient data).
 *
 * @property int $clinic_id
 * @property int $doctor_id
 */
trait BelongsToClinic
{
    /**
     * @return BelongsTo<Clinic, $this>
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->clinic_id === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where($this->qualifyColumn('clinic_id'), $user->clinic_id);

        if (! $user->isManager()) {
            $query->where($this->qualifyColumn('doctor_id'), $user->doctor->id ?? 0);
        }
    }

    public function isVisibleTo(User $user): bool
    {
        if ($user->clinic_id === null || $this->getAttribute('clinic_id') !== $user->clinic_id) {
            return false;
        }

        return $user->isManager()
            || ($user->doctor !== null && $this->getAttribute('doctor_id') === $user->doctor->id);
    }
}

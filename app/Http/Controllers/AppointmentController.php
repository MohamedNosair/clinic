<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::enum(AppointmentStatus::class)],
            'doctor' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $date = isset($filters['date']) ? Carbon::parse($filters['date']) : Carbon::today();

        $scoped = fn () => Appointment::query()
            ->visibleTo($user)
            ->when($user->isManager() && ($filters['doctor'] ?? null), fn (Builder $q) => $q->where('doctor_id', $filters['doctor']));

        $dayQuery = $scoped()->whereBetween('scheduled_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()]);

        $statusCounts = (clone $dayQuery)->pluck('status')->countBy(fn (AppointmentStatus $s) => $s->value);

        $appointments = $dayQuery
            ->with(['patient:id,name,file_number,phone', 'doctor:id,name,specialty,room'])
            ->withExists('medicalRecord')
            ->when($filters['status'] ?? null, fn (Builder $q, string $s) => $q->where('status', $s))
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.trim($term).'%';
                $q->whereHas('patient', fn (Builder $p) => $p
                    ->where('name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('file_number', 'like', $like));
            })
            ->orderBy('scheduled_at')
            ->get()
            ->map(fn (Appointment $a) => [
                'id' => $a->id,
                'date' => $a->scheduled_at->toDateString(),
                'time' => $a->scheduled_at->format('H:i'),
                'duration' => $a->duration_minutes,
                'status' => $a->status->value,
                'statusLabel' => $a->status->label(),
                'type' => $a->type->value,
                'typeLabel' => $a->type->label(),
                'fee' => $a->fee,
                'patient' => [
                    'id' => $a->patient->id,
                    'name' => $a->patient->name,
                    'fileNumber' => $a->patient->file_number,
                    'phone' => $a->patient->phone,
                ],
                'doctor' => ['id' => $a->doctor->id, 'name' => $a->doctor->name, 'specialty' => $a->doctor->specialty],
                'next' => array_map(fn (AppointmentStatus $s) => $s->value, $a->status->nextAllowed()),
                'editable' => in_array($a->status, [AppointmentStatus::Scheduled, AppointmentStatus::CheckedIn], true),
                'hasRecord' => (bool) $a->getAttribute('medical_record_exists'),
            ]);

        // Week strip (Saturday → Friday) with a count per day.
        $weekStart = $date->copy()->startOfWeek(Carbon::SATURDAY);
        $weekCounts = $scoped()
            ->whereBetween('scheduled_at', [$weekStart, $weekStart->copy()->addDays(6)->endOfDay()])
            ->where('status', '!=', AppointmentStatus::Cancelled)
            ->pluck('scheduled_at')
            ->countBy(fn (CarbonImmutable $d) => $d->toDateString());

        $week = collect(range(0, 6))->map(function (int $i) use ($weekStart, $weekCounts) {
            $day = $weekStart->copy()->addDays($i);

            return [
                'date' => $day->toDateString(),
                'count' => $weekCounts->get($day->toDateString(), 0),
                'isFriday' => $day->isFriday(),
            ];
        });

        return Inertia::render('appointments/Index', [
            'date' => $date->toDateString(),
            'today' => Carbon::today()->toDateString(),
            'week' => $week,
            'appointments' => $appointments,
            'statusCounts' => $statusCounts,
            'filters' => [
                'status' => $filters['status'] ?? null,
                'doctor' => isset($filters['doctor']) ? (int) $filters['doctor'] : null,
                'q' => $filters['q'] ?? '',
            ],
            'types' => collect(AppointmentType::cases())->map(fn (AppointmentType $t) => ['value' => $t->value, 'label' => $t->label()]),
            'doctors' => $user->isManager()
                ? Doctor::where('clinic_id', $user->clinic_id)->orderBy('name')->get(['id', 'name', 'specialty'])
                : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $this->validated($request);

        // Only a patient this user may see (same clinic; own patient for a doctor).
        $patient = Patient::query()->visibleTo($user)->find((int) $data['patient_id'])
            ?? throw ValidationException::withMessages(['patient_id' => 'اختر مريضاً من مرضاك.']);

        $start = Carbon::parse($data['date'].' '.$data['time']);
        $this->ensureSlotIsFree($patient->doctor_id, $start, (int) $data['duration']);

        Appointment::create([
            'clinic_id' => $patient->clinic_id,
            'patient_id' => $patient->id,
            'doctor_id' => $patient->doctor_id,
            'scheduled_at' => $start,
            'duration_minutes' => $data['duration'],
            'type' => $data['type'],
            'status' => AppointmentStatus::Scheduled,
            'fee' => $data['fee'] ?? $this->defaultFee($patient->doctor, AppointmentType::from($data['type'])),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'تم حجز موعد '.$patient->name]);

        return to_route('appointments.index', ['date' => $start->toDateString()]);
    }

    public function update(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('update', $appointment);

        if (! in_array($appointment->status, [AppointmentStatus::Scheduled, AppointmentStatus::CheckedIn], true)) {
            throw ValidationException::withMessages(['date' => 'لا يمكن تعديل موعد منتهٍ أو ملغي.']);
        }

        $data = $this->validated($request, updating: true);
        $start = Carbon::parse($data['date'].' '.$data['time']);
        $this->ensureSlotIsFree($appointment->doctor_id, $start, (int) $data['duration'], ignore: $appointment->id);

        $appointment->update([
            'scheduled_at' => $start,
            'duration_minutes' => $data['duration'],
            'type' => $data['type'],
            'fee' => $data['fee'] ?? $appointment->fee,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'تم تعديل الموعد']);

        return to_route('appointments.index', ['date' => $start->toDateString()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'patient_id' => [$updating ? 'nullable' : 'required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', $updating ? 'date' : 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', Rule::in([10, 15, 20, 30, 45, 60])],
            'type' => ['required', Rule::enum(AppointmentType::class)],
            'fee' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ], [], [
            'patient_id' => 'المريض',
            'date' => 'التاريخ',
            'time' => 'الوقت',
            'duration' => 'المدة',
            'type' => 'نوع الزيارة',
            'fee' => 'الرسوم',
        ]);
    }

    private function ensureSlotIsFree(int $doctorId, Carbon $start, int $duration, ?int $ignore = null): void
    {
        $end = $start->copy()->addMinutes($duration);

        $clash = Appointment::query()
            ->where('doctor_id', $doctorId)
            ->whereNotIn('status', [AppointmentStatus::Cancelled, AppointmentStatus::NoShow])
            ->when($ignore, fn (Builder $q) => $q->whereKeyNot($ignore))
            ->whereBetween('scheduled_at', [$start->copy()->subHours(2), $end])
            ->get()
            ->first(fn (Appointment $a) => $a->scheduled_at->lessThan($end)
                && $a->scheduled_at->addMinutes($a->duration_minutes)->greaterThan($start));

        if ($clash) {
            throw ValidationException::withMessages([
                'time' => 'الطبيب عنده موعد آخر الساعة '.$clash->scheduled_at->format('H:i').'. اختر وقتاً آخر.',
            ]);
        }
    }

    private function defaultFee(Doctor $doctor, AppointmentType $type): int
    {
        return match ($type) {
            AppointmentType::FollowUp => (int) round($doctor->consultation_fee * 0.5),
            AppointmentType::Procedure => (int) round($doctor->consultation_fee * 1.5),
            default => $doctor->consultation_fee,
        };
    }
}

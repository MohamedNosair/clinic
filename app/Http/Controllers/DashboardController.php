<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public const OPEN_HOUR = 10;

    public const CLOSE_HOUR = 22;

    /** Minutes in the waiting room before a patient is flagged. */
    public const WAIT_WARNING_MINUTES = 30;

    private User $user;

    public function __invoke(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        // The platform admin's home is the clinics list, not a clinic's day.
        if ($user->isAdmin()) {
            return to_route('clinics.index');
        }

        $this->user = $user;

        $now = Carbon::now();
        $today = $now->copy()->startOfDay();

        $todays = $this->appointments()->with(['patient:id,name,file_number,gender', 'doctor:id,name,specialty,room'])
            ->whereBetween('scheduled_at', [$today, $today->copy()->endOfDay()])
            ->orderBy('scheduled_at')
            ->get();

        return Inertia::render('Dashboard', [
            'clinic' => [
                'now' => $now->toIso8601String(),
                'openHour' => self::OPEN_HOUR,
                'closeHour' => self::CLOSE_HOUR,
                'isOpen' => ! $now->isFriday() && $now->hour >= self::OPEN_HOUR && $now->hour < self::CLOSE_HOUR,
                'waitWarningMinutes' => self::WAIT_WARNING_MINUTES,
            ],
            'today' => $this->todaySummary($todays),
            'kpis' => $this->kpis($now, $todays),
            'timeline' => $this->timeline($todays),
            'queue' => $this->queue($todays, $now),
            'upcoming' => $this->upcoming($todays, $now),
            'weekly' => $this->weeklyVisits($now),
            'visitTypes' => $this->visitTypes($now),
            'doctors' => $this->doctorLoad($todays, $now),
            'recentPatients' => $this->recentPatients($now),
            'role' => $user->role->value,
            'subscription' => $user->clinic?->subscriptionSummary(),
        ]);
    }

    /**
     * Appointments this user may see: the whole clinic for its manager,
     * own for a doctor.
     *
     * @return Builder<Appointment>
     */
    private function appointments(): Builder
    {
        return Appointment::query()->visibleTo($this->user);
    }

    /**
     * Doctors shown on the board: the doctor themself, or the clinic's
     * active doctors for its manager.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Doctor>
     */
    private function doctors(): \Illuminate\Database\Eloquent\Collection
    {
        if (! $this->user->isManager()) {
            return Doctor::query()->whereKey($this->user->doctor->id ?? 0)->get();
        }

        return Doctor::query()
            ->where('clinic_id', $this->user->clinic_id)
            ->where('is_active', true)
            ->orderBy('room')
            ->get();
    }

    /**
     * @param  Collection<int, Appointment>  $todays
     * @return array<string, int>
     */
    private function todaySummary(Collection $todays): array
    {
        $count = fn (AppointmentStatus $s) => $todays->where('status', $s)->count();

        return [
            'total' => $todays->whereNotIn('status', [AppointmentStatus::Cancelled])->count(),
            'completed' => $count(AppointmentStatus::Completed),
            'inProgress' => $count(AppointmentStatus::InProgress),
            'waiting' => $count(AppointmentStatus::CheckedIn),
            'scheduled' => $count(AppointmentStatus::Scheduled),
            'noShow' => $count(AppointmentStatus::NoShow),
            'cancelled' => $count(AppointmentStatus::Cancelled),
        ];
    }

    /**
     * @param  Collection<int, Appointment>  $todays
     * @return array<string, mixed>
     */
    private function kpis(Carbon $now, Collection $todays): array
    {
        $from = $now->copy()->subDays(13)->startOfDay();

        $daily = $this->appointments()
            ->whereBetween('scheduled_at', [$from, $now->copy()->endOfDay()])
            ->get(['scheduled_at', 'status', 'fee'])
            ->groupBy(fn (Appointment $a) => $a->scheduled_at->toDateString());

        $series = collect(range(13, 0))->map(function (int $daysAgo) use ($now, $daily) {
            $date = $now->copy()->subDays($daysAgo)->toDateString();
            $rows = $daily->get($date, collect());

            return [
                'date' => $date,
                'patients' => $rows->whereNotIn('status', [AppointmentStatus::Cancelled])->count(),
                'revenue' => (int) $rows->where('status', AppointmentStatus::Completed)->sum('fee'),
            ];
        })->values();

        $lastWeek = $now->copy()->subWeek();
        $lastWeekRows = $this->appointments()
            ->whereBetween('scheduled_at', [$lastWeek->copy()->startOfDay(), $lastWeek])
            ->get(['status', 'fee']);

        $waiting = $todays->where('status', AppointmentStatus::CheckedIn)
            ->filter(fn (Appointment $a) => $a->checked_in_at !== null)
            ->map(fn (Appointment $a) => (int) $a->checked_in_at->diffInMinutes($now));

        $attendance = function (Carbon $start, Carbon $end): ?float {
            $rows = $this->appointments()
                ->whereBetween('scheduled_at', [$start, $end])
                ->whereIn('status', [AppointmentStatus::Completed, AppointmentStatus::NoShow])
                ->pluck('status');

            return $rows->isEmpty() ? null
                : round($rows->filter(fn ($s) => $s === AppointmentStatus::Completed)->count() / $rows->count() * 100, 1);
        };

        return [
            'patients' => [
                'value' => $todays->whereNotIn('status', [AppointmentStatus::Cancelled])->count(),
                // Same weekday last week, up to the same time of day.
                'compare' => $lastWeekRows->whereNotIn('status', [AppointmentStatus::Cancelled])->count(),
                'trend' => $series->pluck('patients'),
            ],
            'revenue' => [
                'value' => (int) $todays->where('status', AppointmentStatus::Completed)->sum('fee'),
                'compare' => (int) $lastWeekRows->where('status', AppointmentStatus::Completed)->sum('fee'),
                'trend' => $series->pluck('revenue'),
            ],
            'waiting' => [
                'value' => $waiting->count(),
                'avgMinutes' => $waiting->isEmpty() ? null : (int) round($waiting->avg()),
                'longestMinutes' => $waiting->max(),
            ],
            'attendance' => [
                'value' => $attendance($now->copy()->subDays(30), $now),
                'compare' => $attendance($now->copy()->subDays(60), $now->copy()->subDays(30)),
            ],
            'trendDates' => $series->pluck('date'),
        ];
    }

    /**
     * Today's schedule per doctor, for the day timeline.
     *
     * @param  Collection<int, Appointment>  $todays
     * @return array<int, array<string, mixed>>
     */
    private function timeline(Collection $todays): array
    {
        return $this->doctors()
            ->map(fn (Doctor $doctor) => [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'specialty' => $doctor->specialty,
                'room' => $doctor->room,
                'appointments' => $todays->where('doctor_id', $doctor->id)->map(fn (Appointment $a) => [
                    'id' => $a->id,
                    'start' => $a->scheduled_at->format('H:i'),
                    'minute' => $a->scheduled_at->hour * 60 + $a->scheduled_at->minute,
                    'duration' => $a->duration_minutes,
                    'status' => $a->status->value,
                    'statusLabel' => $a->status->label(),
                    'type' => $a->type->label(),
                    'patient' => $a->patient->name,
                ])->values(),
            ])
            ->values()
            ->all();
    }

    /**
     * Who is inside with a doctor now, and who is in the waiting room.
     *
     * @param  Collection<int, Appointment>  $todays
     * @return array<string, mixed>
     */
    private function queue(Collection $todays, Carbon $now): array
    {
        $card = fn (Appointment $a) => [
            'id' => $a->id,
            'ticket' => $a->doctor->room.'-'.str_pad((string) ($todays->where('doctor_id', $a->doctor_id)->values()->search(fn ($x) => $x->id === $a->id) + 1), 2, '0', STR_PAD_LEFT),
            'patient' => $a->patient->name,
            'fileNumber' => $a->patient->file_number,
            'gender' => $a->patient->gender,
            'doctor' => $a->doctor->name,
            'specialty' => $a->doctor->specialty,
            'room' => $a->doctor->room,
            'type' => $a->type->label(),
            'scheduledAt' => $a->scheduled_at->format('H:i'),
            'waitedMinutes' => $a->checked_in_at ? (int) $a->checked_in_at->diffInMinutes($now) : null,
            'inSessionMinutes' => $a->started_at ? (int) $a->started_at->diffInMinutes($now) : null,
            'next' => array_map(fn (AppointmentStatus $s) => $s->value, $a->status->nextAllowed()),
        ];

        return [
            'inSession' => $todays->where('status', AppointmentStatus::InProgress)->sortBy('started_at')->map($card)->values(),
            'waiting' => $todays->where('status', AppointmentStatus::CheckedIn)->sortBy('checked_in_at')->map($card)->values(),
        ];
    }

    /**
     * @param  Collection<int, Appointment>  $todays
     * @return array<int, array<string, mixed>>
     */
    private function upcoming(Collection $todays, Carbon $now): array
    {
        $next = $todays->where('status', AppointmentStatus::Scheduled)
            ->filter(fn (Appointment $a) => $a->scheduled_at->greaterThanOrEqualTo($now->copy()->subMinutes(20)));

        // Outside working hours, show the next working day's first appointments.
        if ($next->isEmpty()) {
            $next = $this->appointments()->with(['patient:id,name,file_number', 'doctor:id,name,specialty,room'])
                ->where('status', AppointmentStatus::Scheduled)
                ->where('scheduled_at', '>', $now)
                ->orderBy('scheduled_at')
                ->limit(6)
                ->get();
        }

        return $next->take(6)->map(fn (Appointment $a) => [
            'id' => $a->id,
            'patient' => $a->patient->name,
            'fileNumber' => $a->patient->file_number,
            'doctor' => $a->doctor->name,
            'specialty' => $a->doctor->specialty,
            'type' => $a->type->label(),
            'time' => $a->scheduled_at->format('H:i'),
            'date' => $a->scheduled_at->toDateString(),
            'isToday' => $a->scheduled_at->isSameDay($now),
            'next' => array_map(fn (AppointmentStatus $s) => $s->value, $a->status->nextAllowed()),
        ])->values()->all();
    }

    /**
     * Completed visits per week for the last 12 weeks (current week partial).
     *
     * @return array<int, array<string, mixed>>
     */
    private function weeklyVisits(Carbon $now): array
    {
        // Weeks start on Saturday, as most Egyptian clinics plan them.
        $weekStart = $now->copy()->startOfWeek(Carbon::SATURDAY);
        $from = $weekStart->copy()->subWeeks(11);

        $rows = $this->appointments()
            ->where('status', AppointmentStatus::Completed)
            ->whereBetween('scheduled_at', [$from, $now])
            ->pluck('scheduled_at');

        return collect(range(0, 11))->map(function (int $i) use ($from, $rows, $now) {
            $start = $from->copy()->addWeeks($i);
            $end = $start->copy()->addWeek();

            return [
                'start' => $start->toDateString(),
                'end' => $end->copy()->subDay()->toDateString(),
                'visits' => $rows->filter(fn (CarbonInterface $d) => $d->greaterThanOrEqualTo($start) && $d->lessThan($end))->count(),
                'isCurrent' => $now->between($start, $end),
            ];
        })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function visitTypes(Carbon $now): array
    {
        $counts = $this->appointments()
            ->where('status', AppointmentStatus::Completed)
            ->where('scheduled_at', '>=', $now->copy()->subDays(30))
            ->pluck('type')
            ->countBy(fn (AppointmentType $t) => $t->value);

        return collect(AppointmentType::cases())->map(fn (AppointmentType $t) => [
            'key' => $t->value,
            'label' => $t->label(),
            'count' => $counts->get($t->value, 0),
        ])->all();
    }

    /**
     * @param  Collection<int, Appointment>  $todays
     * @return array<int, array<string, mixed>>
     */
    private function doctorLoad(Collection $todays, Carbon $now): array
    {
        return $this->doctors()->map(function (Doctor $d) use ($todays, $now) {
            $mine = $todays->where('doctor_id', $d->id)->whereNotIn('status', [AppointmentStatus::Cancelled]);
            $next = $mine->where('status', AppointmentStatus::Scheduled)
                ->first(fn (Appointment $a) => $a->scheduled_at->greaterThanOrEqualTo($now));
            $current = $mine->firstWhere('status', AppointmentStatus::InProgress);

            return [
                'id' => $d->id,
                'name' => $d->name,
                'specialty' => $d->specialty,
                'room' => $d->room,
                'total' => $mine->count(),
                'done' => $mine->where('status', AppointmentStatus::Completed)->count(),
                'waiting' => $mine->where('status', AppointmentStatus::CheckedIn)->count(),
                'revenue' => (int) $mine->where('status', AppointmentStatus::Completed)->sum('fee'),
                'busy' => $current !== null,
                'nextAt' => $next?->scheduled_at->format('H:i'),
            ];
        })->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function recentPatients(Carbon $now): array
    {
        return [
            'thisMonth' => Patient::visibleTo($this->user)->where('created_at', '>=', $now->copy()->startOfMonth())->count(),
            'lastMonth' => Patient::visibleTo($this->user)->whereBetween('created_at', [
                $now->copy()->subMonthNoOverflow()->startOfMonth(),
                $now->copy()->subMonthNoOverflow()->setDay(min($now->day, $now->copy()->subMonthNoOverflow()->daysInMonth)),
            ])->count(),
            'total' => Patient::visibleTo($this->user)->count(),
            'latest' => Patient::visibleTo($this->user)->latest()->limit(5)->get(['id', 'name', 'file_number', 'gender', 'birth_date', 'created_at'])
                ->map(fn (Patient $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'fileNumber' => $p->file_number,
                    'gender' => $p->gender,
                    'age' => $p->birth_date ? (int) $p->birth_date->diffInYears($now) : null,
                    'registeredAt' => $p->created_at->toIso8601String(),
                ])->all(),
        ];
    }
}

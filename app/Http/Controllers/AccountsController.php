<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Money, at three levels:
 * - platform admin: subscription income from clinics (no clinic revenue);
 * - clinic manager: the clinic's visit revenue by doctor, and its subscription;
 * - doctor: their own visit revenue.
 */
class AccountsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $month = isset($filters['month'])
            ? Carbon::createFromFormat('Y-m-d', $filters['month'].'-01')->startOfDay()
            : Carbon::today()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();

        $props = [
            'scope' => $user->isAdmin() ? 'platform' : ($user->isManager() ? 'clinic' : 'doctor'),
            'month' => $month->format('Y-m'),
            'months' => $this->monthOptions(),
        ];

        if ($user->isAdmin()) {
            $props['platform'] = $this->platformOverview($month, $monthEnd);

            return Inertia::render('accounts/Index', $props);
        }

        $prevMonth = $month->copy()->subMonthNoOverflow();
        $completed = fn (Carbon $from, Carbon $to) => Appointment::query()
            ->visibleTo($user)
            ->where('status', AppointmentStatus::Completed)
            ->whereBetween('scheduled_at', [$from, $to]);

        $visits = $completed($month, $monthEnd)->with('doctor:id,name,specialty')->get(['id', 'doctor_id', 'scheduled_at', 'fee', 'type']);

        $props['revenue'] = [
            'total' => (int) $visits->sum('fee'),
            'previous' => (int) $completed($prevMonth, $prevMonth->copy()->endOfMonth())->sum('fee'),
            'visits' => $visits->count(),
            'average' => $visits->count() ? (int) round($visits->avg('fee')) : 0,
            'daily' => $this->daily($month, fn (string $date) => [
                'revenue' => (int) $visits->filter(fn (Appointment $a) => $a->scheduled_at->toDateString() === $date)->sum('fee'),
                'count' => $visits->filter(fn (Appointment $a) => $a->scheduled_at->toDateString() === $date)->count(),
            ]),
            'byType' => collect(AppointmentType::cases())->map(fn (AppointmentType $t) => [
                'label' => $t->label(),
                'visits' => $visits->where('type', $t)->count(),
                'revenue' => (int) $visits->where('type', $t)->sum('fee'),
            ])->sortByDesc('revenue')->values(),
        ];

        if ($user->isManager() && $user->clinic) {
            $props['byDoctor'] = $visits->groupBy('doctor_id')->map(fn (Collection $rows) => [
                'doctor' => $rows->first()->doctor->name,
                'specialty' => $rows->first()->doctor->specialty,
                'visits' => $rows->count(),
                'revenue' => (int) $rows->sum('fee'),
            ])->sortByDesc('revenue')->values()->all();

            $props['subscription'] = [
                'summary' => $user->clinic->subscriptionSummary(),
                'payments' => $this->paymentRows($user->clinic->subscriptionPayments()->with('clinic:id,name')->latest('paid_at')->limit(24)->get()),
            ];
        }

        return Inertia::render('accounts/Index', $props);
    }

    /**
     * @return array<string, mixed>
     */
    private function platformOverview(Carbon $month, Carbon $monthEnd): array
    {
        $payments = SubscriptionPayment::with('clinic:id,name')
            ->whereBetween('paid_at', [$month, $monthEnd])
            ->latest('paid_at')
            ->get();

        $prevMonth = $month->copy()->subMonthNoOverflow();
        $previous = (int) SubscriptionPayment::whereBetween('paid_at', [$prevMonth, $prevMonth->copy()->endOfMonth()])->sum('amount');

        $clinics = Clinic::withCount('doctors')->get();

        $expiring = $clinics
            ->filter(fn (Clinic $c) => $c->isExpiringSoon())
            ->sortBy('subscription_ends_at')
            ->map(fn (Clinic $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'doctors' => $c->doctors_count,
                'endsAt' => $c->subscription_ends_at?->toDateString(),
                'daysLeft' => $c->subscriptionDaysLeft(),
            ])->values();

        return [
            'income' => (int) $payments->sum('amount'),
            'previous' => $previous,
            'paymentsCount' => $payments->count(),
            'daily' => $this->daily($month, fn (string $date) => [
                'revenue' => (int) $payments->filter(fn (SubscriptionPayment $p) => $p->paid_at->toDateString() === $date)->sum('amount'),
                'count' => $payments->filter(fn (SubscriptionPayment $p) => $p->paid_at->toDateString() === $date)->count(),
            ]),
            'clinics' => [
                'total' => $clinics->count(),
                'active' => $clinics->filter(fn (Clinic $c) => $c->hasActiveSubscription())->count(),
                'inactive' => $clinics->filter(fn (Clinic $c) => in_array($c->subscriptionState(), ['suspended', 'expired'], true))->count(),
                'pending' => $clinics->filter(fn (Clinic $c) => $c->subscriptionState() === 'pending')->count(),
                'doctors' => (int) $clinics->filter(fn (Clinic $c) => $c->hasActiveSubscription())->sum('doctors_count'),
            ],
            'expiring' => $expiring,
            'payments' => $this->paymentRows($payments),
        ];
    }

    /**
     * One row per day of the month.
     *
     * @param  callable(string): array{revenue: int, count: int}  $row
     * @return Collection<int, array{date: string, revenue: int, count: int}>
     */
    private function daily(Carbon $month, callable $row): Collection
    {
        return collect(range(1, $month->daysInMonth))->map(function (int $day) use ($month, $row) {
            $date = $month->copy()->setDay($day)->toDateString();

            return ['date' => $date, ...$row($date)];
        });
    }

    /**
     * @param  Collection<int, SubscriptionPayment>  $payments
     * @return array<int, array<string, mixed>>
     */
    private function paymentRows(Collection $payments): array
    {
        return $payments->map(fn (SubscriptionPayment $p) => [
            'id' => $p->id,
            'clinic' => $p->clinic->name ?? '',
            'amount' => $p->amount,
            'months' => $p->months,
            'startsOn' => $p->starts_on->toDateString(),
            'endsOn' => $p->ends_on->toDateString(),
            'paidAt' => $p->paid_at->toIso8601String(),
            'note' => $p->note,
        ])->values()->all();
    }

    /**
     * The last 12 months, newest first.
     *
     * @return array<int, string>
     */
    private function monthOptions(): array
    {
        $start = CarbonImmutable::today()->startOfMonth();

        return collect(range(0, 11))->map(fn (int $i) => $start->subMonthsNoOverflow($i)->format('Y-m'))->all();
    }
}

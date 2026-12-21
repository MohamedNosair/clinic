<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Clinic;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform admin: clinics, their manager accounts and subscriptions.
 * The admin never sees patient data, only counts.
 */
class ClinicController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', Rule::in(['active', 'expiring', 'expired', 'suspended', 'pending'])],
        ]);

        $monthStart = now()->startOfMonth();

        $clinics = Clinic::query()
            ->with(['manager:id,clinic_id,name,email', 'doctors' => fn ($q) => $q->orderBy('name')])
            ->withCount('patients')
            ->withCount(['appointments as visits_this_month' => fn (Builder $q) => $q
                ->where('status', AppointmentStatus::Completed)
                ->where('scheduled_at', '>=', $monthStart)])
            ->withMax('subscriptionPayments', 'paid_at')
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.trim($term).'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('address', 'like', $like)
                    ->orWhereHas('users', fn (Builder $u) => $u->where('email', 'like', $like)->orWhere('name', 'like', $like))
                    ->orWhereHas('doctors', fn (Builder $d) => $d->where('name', 'like', $like)->orWhere('specialty', 'like', $like)));
            })
            ->orderBy('name')
            ->get()
            ->map(function (Clinic $c) {
                $managerDoctor = $c->doctors->firstWhere('user_id', $c->manager?->id);

                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'address' => $c->address,
                    'phone' => $c->phone,
                    'hours' => $c->hours,
                    'kind' => $c->doctors->count() > 1 ? 'center' : 'single',
                    'manager' => $c->manager ? [
                        'id' => $c->manager->id,
                        'name' => $c->manager->name,
                        'email' => $c->manager->email,
                        'isDoctor' => $managerDoctor !== null,
                        'specialty' => $managerDoctor?->specialty,
                        'consultationFee' => $managerDoctor?->consultation_fee,
                    ] : null,
                    'doctors' => $c->doctors->map(fn ($d) => [
                        'id' => $d->id,
                        'name' => $d->name,
                        'specialty' => $d->specialty,
                        'isActive' => $d->is_active,
                    ])->values(),
                    'subscription' => $c->subscriptionSummary(),
                    'patients' => $c->patients_count,
                    'visitsThisMonth' => (int) $c->getAttribute('visits_this_month'),
                    'lastPaymentAt' => $c->getAttribute('subscription_payments_max_paid_at'),
                ];
            });

        $isExpiring = fn (array $c) => $c['subscription']['state'] === 'active'
            && $c['subscription']['daysLeft'] !== null
            && $c['subscription']['daysLeft'] <= Clinic::EXPIRING_SOON_DAYS;

        $counts = [
            'all' => $clinics->count(),
            'active' => $clinics->where('subscription.state', 'active')->count(),
            'expiring' => $clinics->filter($isExpiring)->count(),
            'expired' => $clinics->where('subscription.state', 'expired')->count(),
            'suspended' => $clinics->where('subscription.state', 'suspended')->count(),
            'pending' => $clinics->where('subscription.state', 'pending')->count(),
        ];

        $state = $filters['state'] ?? null;
        $visible = match ($state) {
            null => $clinics,
            'expiring' => $clinics->filter($isExpiring),
            default => $clinics->where('subscription.state', $state),
        };

        return Inertia::render('clinics/Index', [
            'clinics' => $visible->values(),
            'counts' => $counts,
            'filters' => ['q' => $filters['q'] ?? '', 'state' => $state],
            'expiringSoonDays' => Clinic::EXPIRING_SOON_DAYS,
            'pricePerMonth' => SubscriptionPayment::PRICE_PER_MONTH,
        ]);
    }

    /**
     * A new clinic with its manager account; optionally the manager is
     * also its doctor, and optionally the first subscription is paid now.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...$this->clinicRules(),
            'manager_name' => ['required', 'string', 'max:120'],
            'manager_email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'manager_password' => ['required', 'string', Password::default()],
            'manager_is_doctor' => ['boolean'],
            'specialty' => ['required_if_accepted:manager_is_doctor', 'nullable', 'string', 'max:60'],
            'consultation_fee' => ['required_if_accepted:manager_is_doctor', 'nullable', 'integer', 'min:0', 'max:100000'],
            'months' => ['required', 'integer', Rule::in([0, 1, 3, 6, 12])],
            'amount' => ['nullable', 'required_unless:months,0', 'integer', 'min:0', 'max:1000000'],
        ], [], $this->attributes());

        DB::transaction(function () use ($data, $request) {
            $clinic = Clinic::create([
                ...collect($data)->only(['name', 'address', 'phone', 'hours'])->all(),
                'subscription_status' => SubscriptionStatus::Pending,
            ]);

            $manager = User::create([
                'name' => $data['manager_name'],
                'email' => $data['manager_email'],
                'password' => $data['manager_password'],
                'role' => UserRole::Manager,
                'clinic_id' => $clinic->id,
                'email_verified_at' => now(),
            ]);

            if ($data['manager_is_doctor'] ?? false) {
                $manager->doctor()->create([
                    'clinic_id' => $clinic->id,
                    'name' => $data['manager_name'],
                    'specialty' => $data['specialty'],
                    'consultation_fee' => $data['consultation_fee'] ?? 0,
                    'phone' => $data['phone'] ?? null,
                    'room' => '1',
                ]);
            }

            if ($data['months'] > 0) {
                $this->renew($clinic, (int) $data['months'], (int) $data['amount'], null, $request->user());
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'تمت إضافة '.$data['name']]);

        return back();
    }

    public function update(Request $request, Clinic $clinic): RedirectResponse
    {
        $manager = $clinic->manager;

        $data = $request->validate([
            ...$this->clinicRules(),
            'manager_name' => ['required', 'string', 'max:120'],
            'manager_email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($manager?->id)],
            'manager_password' => ['nullable', 'string', Password::default()],
        ], [], $this->attributes());

        DB::transaction(function () use ($clinic, $manager, $data) {
            $clinic->update(collect($data)->only(['name', 'address', 'phone', 'hours'])->all());

            $fields = array_filter([
                'name' => $data['manager_name'],
                'email' => $data['manager_email'],
                'password' => $data['manager_password'] ?? null,
            ]);

            if ($manager) {
                $manager->update($fields);
                $manager->doctor?->update(['name' => $data['manager_name']]);
            } else {
                User::create([...$fields, 'role' => UserRole::Manager, 'clinic_id' => $clinic->id, 'password' => $data['manager_password'] ?? str()->password()]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'تم تحديث بيانات '.$clinic->name]);

        return back();
    }

    /**
     * Renew (with a recorded payment), resume, or suspend a clinic's subscription.
     */
    public function subscription(Request $request, Clinic $clinic): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['renew', 'resume', 'suspend'])],
            'months' => ['required_if:action,renew', 'nullable', 'integer', Rule::in([1, 3, 6, 12])],
            'amount' => ['required_if:action,renew', 'nullable', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:200'],
        ], [], ['months' => 'مدة الاشتراك', 'amount' => 'المبلغ', 'note' => 'الملاحظة']);

        $message = match ($data['action']) {
            'renew' => $this->renew($clinic, (int) $data['months'], (int) $data['amount'], $data['note'] ?? null, $request->user()),
            'resume' => $this->resume($clinic),
            'suspend' => $this->suspend($clinic),
            default => abort(422),
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    private function renew(Clinic $clinic, int $months, int $amount, ?string $note, ?User $by): string
    {
        // Extend from the current end date if it is still running, else from today.
        $startsOn = $clinic->subscription_ends_at !== null && $clinic->subscription_ends_at->isFuture()
            ? Carbon::parse($clinic->subscription_ends_at)->addDay()
            : Carbon::today();
        $endsOn = $startsOn->copy()->addMonthsNoOverflow($months)->subDay();

        SubscriptionPayment::create([
            'clinic_id' => $clinic->id,
            'recorded_by' => $by?->id,
            'amount' => $amount,
            'months' => $months,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'paid_at' => now(),
            'note' => $note,
        ]);

        $clinic->update([
            'subscription_status' => SubscriptionStatus::Active,
            'subscription_ends_at' => $endsOn,
        ]);

        return 'تم تفعيل اشتراك '.$clinic->name.' حتى '.$endsOn->format('Y/m/d');
    }

    private function resume(Clinic $clinic): string
    {
        if ($clinic->subscription_ends_at === null || $clinic->subscription_ends_at->endOfDay()->isPast()) {
            throw ValidationException::withMessages(['action' => 'مدة الاشتراك منتهية. جدّد الاشتراك بدلاً من إعادة التفعيل.']);
        }

        $clinic->update(['subscription_status' => SubscriptionStatus::Active]);

        return 'تمت إعادة تفعيل '.$clinic->name;
    }

    private function suspend(Clinic $clinic): string
    {
        $clinic->update(['subscription_status' => SubscriptionStatus::Suspended]);

        return 'تم إيقاف اشتراك '.$clinic->name.'، ولن يستطيع أحد فيها الدخول';
    }

    /**
     * @return array<string, mixed>
     */
    private function clinicRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:20'],
            'hours' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'name' => 'اسم العيادة',
            'address' => 'العنوان',
            'phone' => 'الهاتف',
            'hours' => 'مواعيد العمل',
            'manager_name' => 'اسم المدير',
            'manager_email' => 'البريد الإلكتروني',
            'manager_password' => 'كلمة المرور',
            'specialty' => 'التخصص',
            'consultation_fee' => 'سعر الكشف',
            'months' => 'مدة الاشتراك',
            'amount' => 'المبلغ',
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Clinic manager: the doctors of their own clinic.
 */
class DoctorController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $monthStart = now()->startOfMonth();
        $today = now()->startOfDay();

        $doctors = Doctor::query()
            ->where('clinic_id', $user->clinic_id)
            ->with('user:id,email,role')
            ->withCount('patients')
            ->withCount(['appointments as visits_this_month' => fn (Builder $q) => $q
                ->where('status', AppointmentStatus::Completed)
                ->where('scheduled_at', '>=', $monthStart)])
            ->withSum(['appointments as revenue_this_month' => fn (Builder $q) => $q
                ->where('status', AppointmentStatus::Completed)
                ->where('scheduled_at', '>=', $monthStart)], 'fee')
            ->withCount(['appointments as today_count' => fn (Builder $q) => $q
                ->whereBetween('scheduled_at', [$today, $today->endOfDay()])
                ->where('status', '!=', AppointmentStatus::Cancelled)])
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.trim($term).'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $like)
                    ->orWhere('specialty', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhereHas('user', fn (Builder $u) => $u->where('email', 'like', $like)));
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn (Doctor $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'specialty' => $d->specialty,
                'room' => $d->room,
                'phone' => $d->phone,
                'email' => $d->user?->email,
                'consultationFee' => $d->consultation_fee,
                'isActive' => $d->is_active,
                // The manager's own doctor profile cannot be switched off.
                'isManager' => $d->user?->role === UserRole::Manager,
                'patients' => $d->patients_count,
                'visitsThisMonth' => (int) $d->getAttribute('visits_this_month'),
                'revenueThisMonth' => (int) $d->getAttribute('revenue_this_month'),
                'today' => (int) $d->getAttribute('today_count'),
            ]);

        return Inertia::render('doctors/Index', [
            'doctors' => $doctors,
            'filters' => ['q' => $filters['q'] ?? ''],
            'counts' => [
                'all' => $doctors->count(),
                'active' => $doctors->where('isActive', true)->count(),
                'inactive' => $doctors->where('isActive', false)->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $manager */
        $manager = $request->user();

        $data = $request->validate([
            ...$this->profileRules(),
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::default()],
        ], [], $this->attributes());

        DB::transaction(function () use ($data, $manager) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => UserRole::Doctor,
                'clinic_id' => $manager->clinic_id,
                'email_verified_at' => now(),
            ]);

            $user->doctor()->create([
                ...collect($data)->only(['name', 'specialty', 'room', 'phone', 'consultation_fee'])->all(),
                'clinic_id' => $manager->clinic_id,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'تمت إضافة '.$data['name'].' إلى العيادة']);

        return back();
    }

    public function update(Request $request, Doctor $doctor): RedirectResponse
    {
        $this->ensureSameClinic($request, $doctor);

        $data = $request->validate([
            ...$this->profileRules(),
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($doctor->user_id)],
            'password' => ['nullable', 'string', Password::default()],
        ], [], $this->attributes());

        DB::transaction(function () use ($doctor, $data) {
            $doctor->update(collect($data)->only(['name', 'specialty', 'room', 'phone', 'consultation_fee'])->all());

            $doctor->user?->update(array_filter([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'] ?? null,
            ]));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'تم تحديث بيانات '.$doctor->name]);

        return back();
    }

    /**
     * Switch a doctor's access on or off. Their records stay in the clinic.
     */
    public function toggle(Request $request, Doctor $doctor): RedirectResponse
    {
        $this->ensureSameClinic($request, $doctor);

        abort_if($doctor->user?->role === UserRole::Manager, 422, 'لا يمكن إيقاف حساب مدير العيادة.');

        $doctor->update(['is_active' => ! $doctor->is_active]);

        Inertia::flash('toast', ['type' => 'success', 'message' => $doctor->is_active
            ? 'تم تفعيل حساب '.$doctor->name
            : 'تم إيقاف حساب '.$doctor->name.'، ولن يستطيع الدخول']);

        return back();
    }

    private function ensureSameClinic(Request $request, Doctor $doctor): void
    {
        abort_unless($doctor->clinic_id === $request->user()?->clinic_id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function profileRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'specialty' => ['required', 'string', 'max:60'],
            'room' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:20'],
            'consultation_fee' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'name' => 'الاسم',
            'specialty' => 'التخصص',
            'room' => 'الغرفة',
            'phone' => 'الهاتف',
            'consultation_fee' => 'سعر الكشف',
            'email' => 'البريد الإلكتروني',
            'password' => 'كلمة المرور',
        ];
    }
}

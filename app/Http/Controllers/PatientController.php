<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'doctor' => ['nullable', 'integer'],
        ]);

        $patients = Patient::query()
            ->visibleTo($user)
            ->with('doctor:id,name,specialty')
            ->withCount('medicalRecords')
            ->withMax('medicalRecords', 'visit_date')
            ->withMin(['appointments as next_appointment_at' => fn (Builder $q) => $q
                ->where('scheduled_at', '>=', now())
                ->whereIn('status', [AppointmentStatus::Scheduled, AppointmentStatus::CheckedIn]),
            ], 'scheduled_at')
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $this->search($q, $term))
            ->when($user->isManager() && ($filters['doctor'] ?? null), fn (Builder $q) => $q->where('doctor_id', $filters['doctor']))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Patient $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'fileNumber' => $p->file_number,
                'phone' => $p->phone,
                'gender' => $p->gender,
                'age' => $p->age(),
                'bloodType' => $p->blood_type,
                'hasAllergies' => filled($p->allergies),
                'doctor' => $p->doctor->name,
                'visits' => $p->medical_records_count,
                'lastVisit' => substr((string) $p->getAttribute('medical_records_max_visit_date'), 0, 10) ?: null,
                'nextAppointment' => $p->getAttribute('next_appointment_at'),
            ]);

        $base = Patient::query()->visibleTo($user);

        return Inertia::render('patients/Index', [
            'patients' => $patients,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'doctor' => isset($filters['doctor']) ? (int) $filters['doctor'] : null,
            ],
            'stats' => [
                'total' => (clone $base)->count(),
                'newThisMonth' => (clone $base)->where('created_at', '>=', now()->startOfMonth())->count(),
                'withAllergies' => (clone $base)->whereNotNull('allergies')->where('allergies', '!=', '')->count(),
            ],
            'doctors' => $this->doctorOptions($user),
            'nextFileNumber' => Patient::nextFileNumber((int) $user->clinic_id),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $this->validated($request, $user);

        $doctorId = $user->isManager() ? $data['doctor_id'] : $user->doctor?->id;
        abort_if($doctorId === null, 422);

        $patient = Patient::create([
            ...$data,
            'clinic_id' => $user->clinic_id,
            'doctor_id' => $doctorId,
            'file_number' => Patient::nextFileNumber((int) $user->clinic_id),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'تم فتح ملف '.$patient->name]);

        return to_route('patients.show', $patient);
    }

    public function show(Request $request, Patient $patient): Response
    {
        Gate::authorize('view', $patient);

        $patient->load('doctor:id,name,specialty');

        $records = $patient->medicalRecords()
            ->with(['doctor:id,name', 'prescription'])
            ->orderByDesc('visit_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (MedicalRecord $r) => [
                'id' => $r->id,
                'visitDate' => $r->visit_date->toDateString(),
                'complaint' => $r->complaint,
                'diagnosis' => $r->diagnosis,
                'treatment' => $r->treatment,
                'notes' => $r->notes,
                'bloodPressure' => $r->blood_pressure,
                'weightKg' => $r->weight_kg,
                'temperatureC' => $r->temperature_c,
                'followUpOn' => $r->follow_up_on?->toDateString(),
                'doctor' => $r->doctor->name,
                'appointmentId' => $r->appointment_id,
                'prescription' => $r->prescription ? [
                    'id' => $r->prescription->id,
                    'code' => $r->prescription->code,
                    'items' => $r->prescription->items,
                    'instructions' => $r->prescription->instructions,
                ] : null,
            ]);

        $appointments = $patient->appointments()
            ->orderByDesc('scheduled_at')
            ->limit(40)
            ->get()
            ->map(fn (Appointment $a) => [
                'id' => $a->id,
                'scheduledAt' => $a->scheduled_at->toIso8601String(),
                'date' => $a->scheduled_at->toDateString(),
                'time' => $a->scheduled_at->format('H:i'),
                'status' => $a->status->value,
                'statusLabel' => $a->status->label(),
                'type' => $a->type->label(),
                'fee' => $a->fee,
                'isUpcoming' => $a->scheduled_at->isFuture()
                    && in_array($a->status, [AppointmentStatus::Scheduled, AppointmentStatus::CheckedIn], true),
            ]);

        return Inertia::render('patients/Show', [
            'patient' => [
                'id' => $patient->id,
                'doctorId' => $patient->doctor_id,
                'name' => $patient->name,
                'fileNumber' => $patient->file_number,
                'phone' => $patient->phone,
                'gender' => $patient->gender,
                'birthDate' => $patient->birth_date?->toDateString(),
                'age' => $patient->age(),
                'bloodType' => $patient->blood_type,
                'allergies' => $patient->allergies,
                'chronicConditions' => $patient->chronic_conditions,
                'notes' => $patient->notes,
                'doctor' => ['name' => $patient->doctor->name, 'specialty' => $patient->doctor->specialty],
                'createdAt' => $patient->created_at->toDateString(),
            ],
            'records' => $records,
            'appointments' => $appointments,
            'stats' => [
                'visits' => $records->count(),
                'lastVisit' => $records->first()['visitDate'] ?? null,
                'firstVisit' => $records->last()['visitDate'] ?? null,
                'nextAppointment' => $appointments->where('isUpcoming', true)->sortBy('scheduledAt')->first(),
                'missed' => $appointments->where('status', AppointmentStatus::NoShow->value)->count(),
            ],
            'doctors' => $this->doctorOptions($request->user()),
            'types' => collect(AppointmentType::cases())->map(fn (AppointmentType $t) => ['value' => $t->value, 'label' => $t->label()]),
        ]);
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        Gate::authorize('update', $patient);

        /** @var User $user */
        $user = $request->user();
        $data = $this->validated($request, $user);

        if (! $user->isManager()) {
            unset($data['doctor_id']);
        }

        $patient->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'تم تحديث بيانات المريض']);

        return back();
    }

    /**
     * Small JSON search used by the appointment form's patient picker.
     */
    public function lookup(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $term = (string) $request->query('q', '');

        $patients = Patient::query()
            ->visibleTo($user)
            ->with('doctor:id,name')
            ->when($term !== '', fn (Builder $q) => $this->search($q, $term))
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (Patient $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'fileNumber' => $p->file_number,
                'phone' => $p->phone,
                'doctor' => $p->doctor->name,
            ]);

        return response()->json($patients);
    }

    /**
     * @param  Builder<Patient>  $query
     */
    private function search(Builder $query, string $term): void
    {
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($term)).'%';

        $query->where(fn (Builder $q) => $q
            ->where('name', 'like', $like)
            ->orWhere('phone', 'like', $like)
            ->orWhere('file_number', 'like', $like));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, User $user): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s-]{7,20}$/'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'blood_type' => ['nullable', Rule::in(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])],
            'allergies' => ['nullable', 'string', 'max:500'],
            'chronic_conditions' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
            // Only the manager assigns a doctor, and only one of their own clinic's.
            'doctor_id' => [Rule::requiredIf($user->isManager()), 'nullable', 'integer',
                Rule::exists('doctors', 'id')->where('clinic_id', $user->clinic_id)],
        ], [], [
            'name' => 'اسم المريض',
            'phone' => 'رقم الهاتف',
            'gender' => 'النوع',
            'birth_date' => 'تاريخ الميلاد',
            'blood_type' => 'فصيلة الدم',
            'allergies' => 'الحساسية',
            'chronic_conditions' => 'الأمراض المزمنة',
            'notes' => 'الملاحظات',
            'doctor_id' => 'الطبيب',
        ]);
    }

    /**
     * @return array<int, array{id: int, name: string, specialty: string}>
     */
    private function doctorOptions(User $user): array
    {
        if (! $user->isManager()) {
            return [];
        }

        return Doctor::query()->where('clinic_id', $user->clinic_id)->orderBy('name')->get(['id', 'name', 'specialty'])
            ->map(fn (Doctor $d) => ['id' => $d->id, 'name' => $d->name, 'specialty' => $d->specialty])
            ->values()
            ->all();
    }
}

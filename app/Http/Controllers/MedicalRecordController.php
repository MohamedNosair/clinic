<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class MedicalRecordController extends Controller
{
    public function store(Request $request, Patient $patient): RedirectResponse
    {
        Gate::authorize('update', $patient);

        $data = $this->validated($request);

        // A visit can only be linked to one of this patient's own appointments.
        if (! empty($data['appointment_id'])) {
            $belongs = Appointment::whereKey($data['appointment_id'])->where('patient_id', $patient->id)->exists();
            abort_unless($belongs, 422);
        }

        $patient->medicalRecords()->create([
            ...$data,
            'clinic_id' => $patient->clinic_id,
            'doctor_id' => $patient->doctor_id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'تمت إضافة الزيارة إلى الهيستوري']);

        return back();
    }

    public function update(Request $request, MedicalRecord $record): RedirectResponse
    {
        Gate::authorize('update', $record);

        $data = $this->validated($request);
        unset($data['appointment_id']);
        $record->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'تم تحديث الزيارة']);

        return back();
    }

    public function destroy(MedicalRecord $record): RedirectResponse
    {
        Gate::authorize('delete', $record);

        $record->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'تم حذف الزيارة']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'visit_date' => ['required', 'date', 'before_or_equal:today'],
            'complaint' => ['nullable', 'string', 'max:1000'],
            'diagnosis' => ['required', 'string', 'max:1000'],
            'treatment' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'blood_pressure' => ['nullable', 'string', 'regex:/^\d{2,3}\/\d{2,3}$/'],
            'weight_kg' => ['nullable', 'numeric', 'between:0.5,400'],
            'temperature_c' => ['nullable', 'numeric', 'between:30,45'],
            'follow_up_on' => ['nullable', 'date', 'after_or_equal:visit_date'],
            'appointment_id' => ['nullable', 'integer'],
        ], [
            'blood_pressure.regex' => 'اكتب الضغط بالشكل 120/80.',
        ], [
            'visit_date' => 'تاريخ الزيارة',
            'complaint' => 'الشكوى',
            'diagnosis' => 'التشخيص',
            'treatment' => 'العلاج',
            'notes' => 'الملاحظات',
            'blood_pressure' => 'الضغط',
            'weight_kg' => 'الوزن',
            'temperature_c' => 'الحرارة',
            'follow_up_on' => 'موعد المتابعة',
        ]);
    }
}

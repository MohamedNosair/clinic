<?php

namespace App\Http\Controllers;

use App\Models\MedicalRecord;
use App\Models\Prescription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PrescriptionController extends Controller
{
    /**
     * Write or rewrite the prescription for one visit, then show it.
     */
    public function save(Request $request, MedicalRecord $record): RedirectResponse
    {
        Gate::authorize('update', $record);

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.name' => ['required', 'string', 'max:120'],
            'items.*.dose' => ['nullable', 'string', 'max:60'],
            'items.*.frequency' => ['nullable', 'string', 'max:60'],
            'items.*.duration' => ['nullable', 'string', 'max:60'],
            'instructions' => ['nullable', 'string', 'max:1500'],
        ], [
            'items.required' => 'أضف دواءً واحداً على الأقل.',
            'items.min' => 'أضف دواءً واحداً على الأقل.',
            'items.*.name.required' => 'اكتب اسم الدواء.',
        ], [
            'instructions' => 'التعليمات',
        ]);

        $items = $this->cleanItems($data['items']);

        $prescription = $record->prescription()->first();

        if ($prescription) {
            $prescription->update(['items' => $items, 'instructions' => $data['instructions'] ?? null]);
        } else {
            $prescription = $record->prescription()->create([
                'clinic_id' => $record->clinic_id,
                'patient_id' => $record->patient_id,
                'doctor_id' => $record->doctor_id,
                'code' => Prescription::nextCode($record->clinic_id),
                'items' => $items,
                'instructions' => $data['instructions'] ?? null,
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'تم حفظ الروشتة '.$prescription->code]);

        return to_route('prescriptions.show', $prescription);
    }

    public function show(Prescription $prescription): Response
    {
        Gate::authorize('view', $prescription);

        $prescription->load(['patient', 'doctor', 'medicalRecord', 'clinic']);
        $patient = $prescription->patient;
        $doctor = $prescription->doctor;
        $clinic = $prescription->clinic;

        return Inertia::render('prescriptions/Show', [
            'prescription' => [
                'id' => $prescription->id,
                'code' => $prescription->code,
                'items' => $prescription->items,
                'instructions' => $prescription->instructions,
                'issuedAt' => $prescription->medicalRecord->visit_date->toDateString(),
                'diagnosis' => $prescription->medicalRecord->diagnosis,
                'followUpOn' => $prescription->medicalRecord->follow_up_on?->toDateString(),
                'recordId' => $prescription->medical_record_id,
            ],
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
                'fileNumber' => $patient->file_number,
                'age' => $patient->age(),
                'gender' => $patient->gender,
                'phone' => $patient->phone,
                'whatsapp' => $this->whatsappNumber($patient->phone),
                'allergies' => $patient->allergies,
            ],
            'doctor' => [
                'name' => $doctor->name,
                'specialty' => $doctor->specialty,
                'phone' => $doctor->phone,
            ],
            // Printed on the prescription: the clinic's own details.
            'clinic' => [
                'name' => $clinic->name,
                'address' => $clinic->address,
                'phone' => $clinic->phone,
                'hours' => $clinic->hours,
            ],
        ]);
    }

    /**
     * Trim each medicine line; empty optional fields become null.
     *
     * @param  array<int, array<string, string|null>>  $items
     * @return list<array{name: string, dose: string|null, frequency: string|null, duration: string|null}>
     */
    private function cleanItems(array $items): array
    {
        $clean = fn (?string $v): ?string => filled($v) ? trim((string) $v) : null;

        return array_values(array_map(fn (array $i) => [
            'name' => trim((string) ($i['name'] ?? '')),
            'dose' => $clean($i['dose'] ?? null),
            'frequency' => $clean($i['frequency'] ?? null),
            'duration' => $clean($i['duration'] ?? null),
        ], $items));
    }

    /**
     * "010 1234 5678" -> "201012345678" for WhatsApp links.
     */
    private function whatsappNumber(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        $code = (string) config('clinic.country_code');

        if (str_starts_with($digits, '00')) {
            return substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            return $code.substr($digits, 1);
        }

        return $digits;
    }
}

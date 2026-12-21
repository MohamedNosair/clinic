<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Prescription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\BuildsClinics;
use Tests\TestCase;

/**
 * No clinic sees another clinic's data; inside a clinic a doctor sees
 * only their own patients, and the manager sees all of them.
 */
class ClinicTenancyTest extends TestCase
{
    use BuildsClinics, RefreshDatabase;

    public function test_a_doctor_lists_only_their_own_patients(): void
    {
        ['doctors' => [$a, $b]] = $this->clinicWithDoctors(2);
        ['doctors' => [$other]] = $this->clinicWithDoctors(1);
        $this->patientOf($a);
        $this->patientOf($a);
        $this->patientOf($b);
        $this->patientOf($other);

        $this->actingAs($a)->get(route('patients.index'))
            ->assertInertia(fn (Assert $page) => $page->component('patients/Index')->where('patients.total', 2)->where('stats.total', 2));
    }

    public function test_a_manager_lists_every_patient_of_their_clinic_only(): void
    {
        ['manager' => $manager, 'doctors' => [$a, $b]] = $this->clinicWithDoctors(2);
        ['doctors' => [$other]] = $this->clinicWithDoctors(1);
        $this->patientOf($a);
        $this->patientOf($b);
        $this->patientOf($other);

        $this->actingAs($manager)->get(route('patients.index'))
            ->assertInertia(fn (Assert $page) => $page->where('patients.total', 2)->has('doctors', 2));
    }

    public function test_patient_files_are_closed_to_other_doctors_and_other_clinics(): void
    {
        ['manager' => $manager, 'doctors' => [$a, $b]] = $this->clinicWithDoctors(2);
        ['manager' => $otherManager] = $this->clinicWithDoctors(1);
        $patient = $this->patientOf($a);

        $this->actingAs($a)->get(route('patients.show', $patient))->assertOk();
        $this->actingAs($manager)->get(route('patients.show', $patient))->assertOk();
        $this->actingAs($b)->get(route('patients.show', $patient))->assertForbidden();
        $this->actingAs($otherManager)->get(route('patients.show', $patient))->assertForbidden();
        $this->actingAs($otherManager)->put(route('patients.update', $patient), ['name' => 'x', 'gender' => 'male', 'doctor_id' => $otherManager->id])
            ->assertForbidden();
    }

    public function test_the_platform_admin_sees_no_patient_data(): void
    {
        ['doctors' => [$a]] = $this->clinicWithDoctors(1);
        $patient = $this->patientOf($a);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('clinics.index'));
        $this->actingAs($admin)->get(route('patients.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('patients.show', $patient))->assertForbidden();
        $this->actingAs($admin)->get(route('appointments.index'))->assertForbidden();
    }

    public function test_new_patients_belong_to_the_clinic_and_file_numbers_run_per_clinic(): void
    {
        ['doctors' => [$a]] = $this->clinicWithDoctors(1);
        ['doctors' => [$other]] = $this->clinicWithDoctors(1);

        $this->actingAs($a)->post(route('patients.store'), ['name' => 'مريض أ', 'gender' => 'male'])->assertRedirect();
        $this->actingAs($other)->post(route('patients.store'), ['name' => 'مريض ب', 'gender' => 'female'])->assertRedirect();

        $first = Patient::where('name', 'مريض أ')->firstOrFail();
        $second = Patient::where('name', 'مريض ب')->firstOrFail();
        $this->assertSame($a->clinic_id, $first->clinic_id);
        $this->assertSame($a->doctor->id, $first->doctor_id);
        $this->assertSame('P-01001', $first->file_number);
        $this->assertSame('P-01001', $second->file_number);
    }

    public function test_a_manager_cannot_assign_a_doctor_from_another_clinic(): void
    {
        ['manager' => $manager] = $this->clinicWithDoctors(1);
        ['doctors' => [$other]] = $this->clinicWithDoctors(1);

        $this->actingAs($manager)
            ->post(route('patients.store'), ['name' => 'مريض', 'gender' => 'male', 'doctor_id' => $other->doctor->id])
            ->assertSessionHasErrors('doctor_id');

        $this->assertDatabaseMissing('patients', ['name' => 'مريض']);
    }

    public function test_patient_lookup_is_scoped(): void
    {
        ['doctors' => [$a, $b]] = $this->clinicWithDoctors(2);
        $this->patientOf($a, ['name' => 'سامي الأول']);
        $this->patientOf($b, ['name' => 'سامي الثاني']);

        $this->actingAs($a)->getJson(route('patients.lookup', ['q' => 'سامي']))
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.name', 'سامي الأول');
    }

    public function test_booking_is_limited_to_visible_patients_and_free_slots(): void
    {
        ['doctors' => [$a]] = $this->clinicWithDoctors(1);
        ['doctors' => [$other]] = $this->clinicWithDoctors(1);
        $mine = $this->patientOf($a);
        $theirs = $this->patientOf($other);
        $date = now()->addDay()->toDateString();
        $slot = ['date' => $date, 'time' => '11:00', 'duration' => 20, 'type' => 'new'];

        $this->actingAs($a)->post(route('appointments.store'), ['patient_id' => $theirs->id, ...$slot])
            ->assertSessionHasErrors('patient_id');

        $this->actingAs($a)->post(route('appointments.store'), ['patient_id' => $mine->id, ...$slot])
            ->assertSessionHasNoErrors();

        $appointment = Appointment::firstOrFail();
        $this->assertSame($a->clinic_id, $appointment->clinic_id);
        $this->assertSame(400, $appointment->fee);

        // Overlapping the same doctor's slot is refused.
        $this->actingAs($a)->post(route('appointments.store'), ['patient_id' => $mine->id, ...$slot, 'time' => '11:10'])
            ->assertSessionHasErrors('time');
    }

    public function test_appointments_of_another_clinic_cannot_be_changed(): void
    {
        ['manager' => $manager] = $this->clinicWithDoctors(1);
        ['doctors' => [$other]] = $this->clinicWithDoctors(1);
        $appointment = Appointment::factory()->create(['patient_id' => $this->patientOf($other)->id]);

        $this->actingAs($manager)->patch(route('appointments.status', $appointment), ['status' => 'checked_in'])->assertForbidden();
        $this->assertSame(AppointmentStatus::Scheduled, $appointment->refresh()->status);

        $this->actingAs($manager)->get(route('appointments.index', ['date' => $appointment->scheduled_at->toDateString()]))
            ->assertInertia(fn (Assert $page) => $page->has('appointments', 0));
    }

    public function test_visits_and_prescriptions_stay_inside_the_clinic(): void
    {
        ['doctors' => [$a, $b]] = $this->clinicWithDoctors(2);
        ['manager' => $otherManager] = $this->clinicWithDoctors(1);
        $patient = $this->patientOf($a, ['phone' => '010 1234 5678']);

        $this->actingAs($a)->post(route('records.store', $patient), [
            'visit_date' => now()->toDateString(),
            'diagnosis' => 'نزلة برد',
            'blood_pressure' => '120/80',
        ])->assertSessionHasNoErrors();

        $record = MedicalRecord::firstOrFail();
        $this->assertSame($patient->clinic_id, $record->clinic_id);

        // The list gets a plain date for the last visit, whatever the column stores.
        $this->actingAs($a)->get(route('patients.index'))
            ->assertInertia(fn (Assert $page) => $page->where('patients.data.0.lastVisit', now()->toDateString()));

        $this->actingAs($b)->put(route('records.update', $record), ['visit_date' => now()->toDateString(), 'diagnosis' => 'x'])->assertForbidden();
        $this->actingAs($b)->put(route('prescriptions.save', $record), ['items' => [['name' => 'x']]])->assertForbidden();

        $this->actingAs($a)->put(route('prescriptions.save', $record), [
            'items' => [['name' => ' باراسيتامول 500 ', 'dose' => 'قرص', 'frequency' => '', 'duration' => '5 أيام']],
            'instructions' => 'راحة',
        ])->assertRedirect();

        $rx = Prescription::firstOrFail();
        $this->assertSame('RX-000001', $rx->code);
        $this->assertSame($record->clinic_id, $rx->clinic_id);
        $this->assertSame([['name' => 'باراسيتامول 500', 'dose' => 'قرص', 'frequency' => null, 'duration' => '5 أيام']], $rx->items);

        // Saving again updates the same prescription.
        $this->actingAs($a)->put(route('prescriptions.save', $record), ['items' => [['name' => 'فيتامين د']]]);
        $this->assertSame(1, Prescription::count());
        $this->assertSame('فيتامين د', $rx->refresh()->items[0]['name']);

        $this->actingAs($a)->get(route('prescriptions.show', $rx))
            ->assertInertia(fn (Assert $page) => $page
                ->component('prescriptions/Show')
                ->where('patient.whatsapp', '201012345678')
                ->where('clinic.name', $a->clinic->name)
                ->where('doctor.name', $a->doctor->name));

        $this->actingAs($b)->get(route('prescriptions.show', $rx))->assertForbidden();
        $this->actingAs($otherManager)->get(route('prescriptions.show', $rx))->assertForbidden();
    }

    public function test_prescription_needs_at_least_one_named_medicine(): void
    {
        ['doctors' => [$a]] = $this->clinicWithDoctors(1);
        $patient = $this->patientOf($a);
        $record = MedicalRecord::create([
            'clinic_id' => $patient->clinic_id, 'patient_id' => $patient->id, 'doctor_id' => $patient->doctor_id,
            'visit_date' => now()->toDateString(), 'diagnosis' => 'x',
        ]);

        $this->actingAs($a)->put(route('prescriptions.save', $record), ['items' => []])->assertSessionHasErrors('items');
        $this->actingAs($a)->put(route('prescriptions.save', $record), ['items' => [['name' => '']]])->assertSessionHasErrors('items.0.name');
    }
}

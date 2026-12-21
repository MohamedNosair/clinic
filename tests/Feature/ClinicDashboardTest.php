<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use Database\Seeders\ClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClinicDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A Monday at 6:10 pm: clinic open, a live day.
        Carbon::setTestNow('2026-12-21 18:10:00');
        $this->seed(ClinicSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function manager(): User
    {
        // The medical center's manager sees all three of its doctors.
        return User::where('email', 'shifa@clinic.test')->firstOrFail();
    }

    public function test_dashboard_renders_a_live_clinic_day(): void
    {
        $this->actingAs($this->manager())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('clinic.isOpen', true)
                ->has('timeline', 3)
                ->where('role', 'manager')
                ->has('weekly', 12)
                ->has('visitTypes', 4)
                ->has('queue.waiting')
                ->has('queue.inSession')
                ->where('today.total', fn ($total) => $total > 0)
            );
    }

    public function test_dashboard_reports_the_clinic_closed_outside_hours(): void
    {
        Carbon::setTestNow('2026-12-21 23:30:00');

        $this->actingAs($this->manager())
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('clinic.isOpen', false));
    }

    public function test_front_desk_can_move_a_patient_through_the_visit(): void
    {
        $manager = $this->manager();
        $this->actingAs($manager);

        $appointment = Appointment::where('status', AppointmentStatus::Scheduled)
            ->where('clinic_id', $manager->clinic_id)
            ->where('scheduled_at', '>', now())
            ->firstOrFail();

        foreach ([AppointmentStatus::CheckedIn, AppointmentStatus::InProgress, AppointmentStatus::Completed] as $next) {
            $this->from(route('dashboard'))
                ->patch(route('appointments.status', $appointment), ['status' => $next->value])
                ->assertRedirect(route('dashboard'));

            $this->assertSame($next, $appointment->refresh()->status);
        }

        $this->assertNotNull($appointment->checked_in_at);
        $this->assertNotNull($appointment->started_at);
        $this->assertNotNull($appointment->completed_at);
    }

    public function test_invalid_status_jumps_are_rejected(): void
    {
        $manager = $this->manager();
        $this->actingAs($manager);

        $appointment = Appointment::where('status', AppointmentStatus::Scheduled)->where('clinic_id', $manager->clinic_id)->firstOrFail();

        $this->patch(route('appointments.status', $appointment), ['status' => AppointmentStatus::Completed->value]);

        $this->assertSame(AppointmentStatus::Scheduled, $appointment->refresh()->status);
    }

    public function test_a_doctor_sees_only_their_own_day(): void
    {
        $mona = User::where('email', 'mona@clinic.test')->firstOrFail();

        $this->actingAs($mona)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('role', 'doctor')
                ->has('timeline', 1)
                ->where('timeline.0.id', $mona->doctor->id)
            );
    }

    public function test_guests_cannot_change_appointments(): void
    {
        $appointment = Appointment::firstOrFail();

        $this->patch(route('appointments.status', $appointment), ['status' => 'checked_in'])
            ->assertRedirect(route('login'));
    }
}

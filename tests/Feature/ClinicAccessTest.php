<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Clinic;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsClinics;
use Tests\TestCase;

/**
 * Who can sign in (the clinic's subscription, the manager's switch) and
 * who can manage what (platform admin → clinics, manager → doctors).
 */
class ClinicAccessTest extends TestCase
{
    use BuildsClinics, RefreshDatabase;

    private function login(User $user): TestResponse
    {
        return $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    }

    public function test_everyone_in_an_active_clinic_can_sign_in(): void
    {
        ['manager' => $manager, 'doctors' => [$doctor]] = $this->clinicWithDoctors(1);

        $this->login($doctor)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($doctor);
        auth()->logout();

        $this->login($manager)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($manager);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function blockedClinics(): array
    {
        return [
            'suspended' => ['suspended', 'تم إيقاف اشتراك العيادة'],
            'pending' => ['pending', 'بانتظار التفعيل'],
            'expired' => ['expired', 'انتهى اشتراك العيادة'],
        ];
    }

    #[DataProvider('blockedClinics')]
    public function test_nobody_in_a_blocked_clinic_can_sign_in(string $state, string $message): void
    {
        $clinic = Clinic::factory()->{$state}()->create();
        ['manager' => $manager, 'doctors' => [$doctor]] = $this->clinicWithDoctors(1, $clinic);

        foreach ([$manager, $doctor] as $user) {
            $this->login($user)->assertSessionHasErrors('email');
            $this->assertStringContainsString($message, session('errors')->first('email'));
            $this->assertGuest();
        }
    }

    public function test_suspending_a_clinic_signs_out_its_open_sessions(): void
    {
        ['clinic' => $clinic, 'doctors' => [$doctor]] = $this->clinicWithDoctors(1);

        $this->actingAs($doctor)->get(route('patients.index'))->assertOk();

        $clinic->update(['subscription_status' => SubscriptionStatus::Suspended]);

        $this->actingAs($doctor->fresh())->get(route('patients.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_doctor_switched_off_by_the_manager_cannot_sign_in(): void
    {
        ['manager' => $manager, 'doctors' => [$doctor]] = $this->clinicWithDoctors(1);

        $this->actingAs($manager)->patch(route('doctors.toggle', $doctor->doctor))->assertRedirect();
        $this->assertFalse($doctor->doctor->refresh()->is_active);
        auth()->logout();

        $this->login($doctor)->assertSessionHasErrors('email');
        $this->assertStringContainsString('إدارة العيادة', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_each_role_reaches_only_its_own_management_pages(): void
    {
        ['manager' => $manager, 'doctors' => [$doctor]] = $this->clinicWithDoctors(1);
        $admin = $this->admin();

        $this->actingAs($doctor)->get(route('doctors.index'))->assertForbidden();
        $this->actingAs($doctor)->get(route('clinics.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('clinics.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('doctors.index'))->assertForbidden();

        $this->actingAs($manager)->get(route('doctors.index'))
            ->assertInertia(fn (Assert $page) => $page->component('doctors/Index')->has('doctors', 1));
        $this->actingAs($admin)->get(route('clinics.index'))
            ->assertInertia(fn (Assert $page) => $page->component('clinics/Index')->has('clinics', 1));
    }

    public function test_a_manager_adds_doctors_to_their_own_clinic(): void
    {
        ['manager' => $manager, 'clinic' => $clinic] = $this->clinicWithDoctors(0);

        $this->actingAs($manager)->post(route('doctors.store'), [
            'name' => 'د. ليلى', 'specialty' => 'رمد', 'consultation_fee' => 300,
            'email' => 'laila@example.com', 'password' => 'password',
        ])->assertSessionHasNoErrors();

        $doctor = User::where('email', 'laila@example.com')->firstOrFail();
        $this->assertSame(UserRole::Doctor, $doctor->role);
        $this->assertSame($clinic->id, $doctor->clinic_id);
        $this->assertSame($clinic->id, $doctor->doctor->clinic_id);
    }

    public function test_a_manager_cannot_touch_another_clinics_doctors_or_switch_themself_off(): void
    {
        ['manager' => $manager, 'clinic' => $clinic] = $this->clinicWithDoctors(0);
        ['doctors' => [$other]] = $this->clinicWithDoctors(1);
        $ownProfile = $manager->doctor()->create(['clinic_id' => $clinic->id, 'name' => $manager->name, 'specialty' => 'باطنة']);

        $this->actingAs($manager)->patch(route('doctors.toggle', $other->doctor))->assertNotFound();
        $this->actingAs($manager)->put(route('doctors.update', $other->doctor), [])->assertNotFound();
        $this->actingAs($manager)->patch(route('doctors.toggle', $ownProfile))->assertStatus(422);
    }

    public function test_the_admin_adds_a_one_doctor_clinic_with_a_paid_subscription(): void
    {
        $this->actingAs($this->admin())->post(route('clinics.store'), [
            'name' => 'عيادة د. سمير',
            'manager_name' => 'د. سمير',
            'manager_email' => 'samir@example.com',
            'manager_password' => 'password',
            'manager_is_doctor' => true,
            'specialty' => 'قلب',
            'consultation_fee' => 600,
            'months' => 3,
            'amount' => 4500,
        ])->assertSessionHasNoErrors();

        $clinic = Clinic::where('name', 'عيادة د. سمير')->firstOrFail();
        $manager = User::where('email', 'samir@example.com')->firstOrFail();

        $this->assertTrue($clinic->hasActiveSubscription());
        $this->assertSame(UserRole::Manager, $manager->role);
        $this->assertSame('قلب', $manager->doctor->specialty);
        $this->assertSame(4500, SubscriptionPayment::where('clinic_id', $clinic->id)->value('amount'));

        $this->login($manager)->assertRedirect(route('dashboard'));
    }

    public function test_the_admin_renews_suspends_and_resumes_a_clinic(): void
    {
        $clinic = Clinic::factory()->create(['subscription_ends_at' => now()->addDays(10)->toDateString()]);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('clinics.subscription', $clinic), ['action' => 'renew', 'months' => 1, 'amount' => 1500])
            ->assertSessionHasNoErrors();
        // Renewal extends the running period rather than restarting it.
        $this->assertTrue($clinic->refresh()->subscription_ends_at->isSameDay(now()->addDays(11)->addMonthNoOverflow()->subDay()));

        $this->actingAs($admin)->post(route('clinics.subscription', $clinic), ['action' => 'suspend']);
        $this->assertSame('suspended', $clinic->refresh()->subscriptionState());

        $this->actingAs($admin)->post(route('clinics.subscription', $clinic), ['action' => 'resume']);
        $this->assertSame('active', $clinic->refresh()->subscriptionState());
    }

    public function test_an_expired_clinic_must_be_renewed_not_resumed(): void
    {
        $clinic = Clinic::factory()->suspended()->create(['subscription_ends_at' => now()->subDay()->toDateString()]);

        $this->actingAs($this->admin())->post(route('clinics.subscription', $clinic), ['action' => 'resume'])
            ->assertSessionHasErrors('action');
        $this->assertSame('suspended', $clinic->refresh()->subscriptionState());
    }

    public function test_accounts_show_each_role_its_own_figures(): void
    {
        ['manager' => $manager, 'doctors' => [$doctor]] = $this->clinicWithDoctors(1);

        $this->actingAs($this->admin())->get(route('accounts.index'))
            ->assertInertia(fn (Assert $page) => $page->where('scope', 'platform')->has('platform.daily')->missing('revenue'));

        $this->actingAs($manager)->get(route('accounts.index'))
            ->assertInertia(fn (Assert $page) => $page->where('scope', 'clinic')->has('revenue')->has('byDoctor')->has('subscription'));

        $this->actingAs($doctor)->get(route('accounts.index'))
            ->assertInertia(fn (Assert $page) => $page->where('scope', 'doctor')->has('revenue')->missing('byDoctor')->missing('subscription'));
    }
}

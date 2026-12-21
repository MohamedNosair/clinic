<?php

namespace Tests\Feature\Auth;

use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_registering_requests_a_clinic_subscription()
    {
        $response = $this->post(route('register.store'), [
            'clinic_name' => 'عيادة د. أحمد',
            'name' => 'د. أحمد',
            'specialty' => 'أطفال',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        // The clinic waits for the platform admin: no sign-in yet.
        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame(UserRole::Manager, $user->role);
        $this->assertSame('عيادة د. أحمد', $user->clinic->name);
        $this->assertSame(SubscriptionStatus::Pending, $user->clinic->subscription_status);
        $this->assertSame('أطفال', $user->doctor->specialty);
        $this->assertSame($user->clinic_id, $user->doctor->clinic_id);
    }

    public function test_a_clinic_name_is_required()
    {
        $this->post(route('register.store'), [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('clinic_name');
    }
}

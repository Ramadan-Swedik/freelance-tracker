<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_page_is_displayed()
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/security')
                ->where('canManageTwoFactor', true)
                ->where('twoFactorEnabled', false),
            );
    }

    public function test_security_page_requires_password_confirmation_when_enabled()
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        $user = User::factory()->create();

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);

        $response = $this->actingAs($user)
            ->get(route('security.edit'));

        $response->assertRedirect(route('password.confirm'));
    }

    public function test_security_page_renders_without_two_factor_when_feature_is_disabled()
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        config(['fortify.features' => []]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/security')
                ->where('canManageTwoFactor', false)
                ->missing('twoFactorEnabled')
                ->missing('requiresConfirmation'),
            );
    }

    public function test_password_can_be_updated()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('security.edit'))
            ->put(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('security.edit'));

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('security.edit'))
            ->put(route('user-password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect(route('security.edit'));
    }

    public function test_confirming_password_opens_security_page_and_navigating_away_clears_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('security.edit'))
            ->assertRedirect(route('password.confirm'));

        $this->actingAs($user)
            ->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertRedirect(route('security.edit'));

        $this->actingAs($user)
            ->get(route('security.edit'))
            ->assertOk();

        // Visiting another page clears password confirmation
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('security.edit'))
            ->assertRedirect(route('password.confirm'));

        // Confirm again, then leave to another settings page
        $this->actingAs($user)
            ->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertRedirect(route('security.edit'));

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('security.edit'))
            ->assertRedirect(route('password.confirm'));
    }

    public function test_updating_password_from_security_page_does_not_reprompt_for_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('security.edit'))
            ->assertOk();

        $this->actingAs($user)
            ->from(route('security.edit'))
            ->put(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('security.edit'));

        $this->actingAs($user)
            ->get(route('security.edit'))
            ->assertOk();
    }

    public function test_two_factor_actions_on_security_page_do_not_reprompt_for_password_confirmation(): void
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('security.edit'))
            ->assertOk();

        $enableResponse = $this->actingAs($user)
            ->post(route('two-factor.enable'));
        $enableResponse->assertRedirect();
        $this->assertNotSame(route('password.confirm'), $enableResponse->headers->get('Location'));

        $this->actingAs($user)
            ->get(route('two-factor.qr-code'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('two-factor.secret-key'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('two-factor.recovery-codes'))
            ->assertOk();

        $regenerateResponse = $this->actingAs($user)
            ->post(route('two-factor.regenerate-recovery-codes'));
        $regenerateResponse->assertRedirect();
        $this->assertNotSame(route('password.confirm'), $regenerateResponse->headers->get('Location'));

        $disableResponse = $this->actingAs($user)
            ->delete(route('two-factor.disable'));
        $disableResponse->assertRedirect();
        $this->assertNotSame(route('password.confirm'), $disableResponse->headers->get('Location'));

        $this->actingAs($user)
            ->get(route('security.edit'))
            ->assertOk();
    }
}

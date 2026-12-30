<?php

namespace Tests\Feature\Auth;

use App\Actions\Fortify\ResetUserPassword;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class SocialAuthTest extends TestCase
{
    use RefreshDatabase;

    private function configureProviders(bool $google = true, bool $github = true): void
    {
        config([
            'services.google.client_id' => $google ? 'google-client-id' : null,
            'services.google.client_secret' => $google ? 'google-client-secret' : null,
            'services.google.redirect' => '/auth/google/callback',
            'services.github.client_id' => $github ? 'github-client-id' : null,
            'services.github.client_secret' => $github ? 'github-client-secret' : null,
            'services.github.redirect' => '/auth/github/callback',
        ]);
    }

    public function test_login_and_register_pages_receive_only_configured_social_providers(): void
    {
        $this->configureProviders(google: false, github: false);

        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/login')
                ->where('socialProviders', [])
            );

        $this->get(route('register'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/register')
                ->where('socialProviders', [])
            );

        $this->configureProviders(google: true, github: false);

        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/login')
                ->where('socialProviders', ['google'])
            );

        $this->configureProviders(google: true, github: true);

        $this->get(route('register'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/register')
                ->where('socialProviders', ['google', 'github'])
            );
    }

    public function test_unsupported_or_unconfigured_providers_return_404_on_redirect_and_callback(): void
    {
        $this->configureProviders(google: false, github: false);

        $this->get('/auth/apple/redirect')->assertNotFound();
        $this->get('/auth/apple/callback')->assertNotFound();
        $this->get(route('social.redirect', 'google'))->assertNotFound();
        $this->get(route('social.callback', 'google'))->assertNotFound();
        $this->get(route('social.redirect', 'github'))->assertNotFound();
        $this->get(route('social.callback', 'github'))->assertNotFound();
    }

    public function test_redirect_sends_guest_to_google_and_github_with_email_scope(): void
    {
        $this->configureProviders(google: true, github: true);

        $googleDriver = Mockery::mock(AbstractProvider::class);
        $googleDriver->shouldReceive('redirectUrl')
            ->once()
            ->with(route('social.callback', 'google'))
            ->andReturnSelf();
        $googleDriver->shouldReceive('redirect')
            ->once()
            ->andReturn(new RedirectResponse('https://accounts.google.com/o/oauth2/auth'));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($googleDriver);

        $this->get(route('social.redirect', 'google'))
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth');

        $githubDriver = Mockery::mock(AbstractProvider::class);
        $githubDriver->shouldReceive('redirectUrl')
            ->once()
            ->with(route('social.callback', 'github'))
            ->andReturnSelf();
        $githubDriver->shouldReceive('scopes')
            ->once()
            ->with(['user:email'])
            ->andReturnSelf();
        $githubDriver->shouldReceive('redirect')
            ->once()
            ->andReturn(new RedirectResponse('https://github.com/login/oauth/authorize'));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('github')
            ->andReturn($githubDriver);

        $this->get(route('social.redirect', 'github'))
            ->assertRedirect('https://github.com/login/oauth/authorize');
    }

    public function test_provider_sends_the_visitor_back_to_the_site_they_are_on_not_app_url(): void
    {
        $this->configureProviders(google: true, github: true);
        config(['app.url' => 'http://localhost']);

        foreach (['google', 'github'] as $provider) {
            $location = $this->get("https://freelance.example/auth/{$provider}/redirect")
                ->assertRedirect()
                ->headers->get('Location');

            $this->assertStringContainsString(
                'redirect_uri='.urlencode("https://freelance.example/auth/{$provider}/callback"),
                (string) $location,
            );
        }
    }

    public function test_google_callback_creates_passwordless_user_fires_login_event_and_lands_on_dashboard(): void
    {
        $this->configureProviders(google: true, github: false);
        Event::fake([Login::class]);

        $socialUser = SocialiteUser::fake([
            'id' => 'google-123',
            'name' => 'Omar Elkaleh',
            'email' => 'Omar@Example.com',
            'email_verified' => true,
        ]);

        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->once()->andReturn($socialUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($driver);

        $response = $this->get(route('social.callback', 'google'));

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'omar@example.com')->firstOrFail();
        $this->assertSame('Omar Elkaleh', $user->name);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-123',
        ]);

        Event::assertDispatched(Login::class, fn (Login $event): bool => $event->user->getAuthIdentifier() === $user->id);
    }

    public function test_github_callback_handles_null_name_and_missing_email_verified_flag(): void
    {
        $this->configureProviders(google: false, github: true);

        $socialUser = SocialiteUser::fake([
            'id' => 'github-456',
            'name' => null,
            'nickname' => 'omardev',
            'email' => 'dev@example.com',
        ]);

        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->once()->andReturn($socialUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('github')
            ->andReturn($driver);

        $this->get(route('social.callback', 'github'))
            ->assertRedirect(route('dashboard', absolute: false));

        $user = User::query()->where('email', 'dev@example.com')->firstOrFail();
        $this->assertSame('omardev', $user->name);
        $this->assertNull($user->password);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'github',
            'provider_id' => 'github-456',
        ]);
    }

    public function test_callback_rejects_unverified_google_email_and_missing_github_email(): void
    {
        $this->configureProviders(google: true, github: true);

        $unverifiedGoogle = SocialiteUser::fake([
            'id' => 'google-unverified',
            'name' => 'Unverified User',
            'email' => 'unverified@example.com',
            'email_verified' => false,
        ]);

        $googleDriver = Mockery::mock(Provider::class);
        $googleDriver->shouldReceive('user')->once()->andReturn($unverifiedGoogle);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($googleDriver);

        $this->get(route('social.callback', 'google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['social']);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);

        $noEmailGithub = SocialiteUser::fake([
            'id' => 'github-no-email',
            'name' => 'No Email',
            'email' => null,
        ]);

        $githubDriver = Mockery::mock(Provider::class);
        $githubDriver->shouldReceive('user')->once()->andReturn($noEmailGithub);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('github')
            ->andReturn($githubDriver);

        $this->get(route('social.callback', 'github'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['social']);

        $this->assertGuest();
    }

    public function test_callback_does_not_auto_link_existing_password_account(): void
    {
        $this->configureProviders(google: true, github: false);

        $existing = User::factory()->create([
            'email' => 'existing@example.com',
            'password' => 'password',
        ]);

        $socialUser = SocialiteUser::fake([
            'id' => 'google-777',
            'name' => 'Existing User',
            'email' => 'EXISTING@example.com',
            'email_verified' => true,
        ]);

        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->once()->andReturn($socialUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($driver);

        $this->get(route('social.callback', 'google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'social' => 'This email already has an account. Log in with your password.',
            ]);

        $this->assertGuest();
        $this->assertSame(0, SocialAccount::query()->where('user_id', $existing->id)->count());
    }

    public function test_existing_linked_social_user_with_two_factor_is_redirected_to_two_factor_challenge(): void
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
        $this->configureProviders(google: true, github: false);

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);

        $user = User::factory()->withTwoFactor()->create([
            'email' => 'twofactor@example.com',
        ]);

        $user->socialAccounts()->create([
            'provider' => 'google',
            'provider_id' => 'google-2fa',
        ]);

        $socialUser = SocialiteUser::fake([
            'id' => 'google-2fa',
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => true,
        ]);

        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->once()->andReturn($socialUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($driver);

        $this->get(route('social.callback', 'google'))
            ->assertRedirect(route('two-factor.login'))
            ->assertSessionHas('login.id', $user->id);

        $this->assertGuest();
    }

    public function test_cancelled_invalid_state_and_provider_errors_redirect_to_login_with_social_error(): void
    {
        $this->configureProviders(google: true, github: true);

        // User cancelled on provider screen
        $this->get(route('social.callback', ['provider' => 'google', 'error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['social']);

        // Invalid OAuth state
        $invalidStateDriver = Mockery::mock(Provider::class);
        $invalidStateDriver->shouldReceive('user')->once()->andThrow(new InvalidStateException);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($invalidStateDriver);

        $this->get(route('social.callback', 'google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['social']);

        // Unexpected provider failure
        $failingDriver = Mockery::mock(Provider::class);
        $failingDriver->shouldReceive('user')->once()->andThrow(new RuntimeException('Upstream error'));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('github')
            ->andReturn($failingDriver);

        $this->get(route('social.callback', 'github'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['social']);

        $this->assertGuest();
    }

    public function test_passwordless_social_user_can_set_password_via_reset_flow(): void
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Social Freelancer',
            'email' => 'social@example.com',
            'password' => null,
            'email_verified_at' => now(),
        ])->save();

        $this->assertNull($user->password);

        (new ResetUserPassword)->reset($user, [
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ]);

        $this->assertTrue(Hash::check('new-secure-password', (string) $user->refresh()->password));
    }
}

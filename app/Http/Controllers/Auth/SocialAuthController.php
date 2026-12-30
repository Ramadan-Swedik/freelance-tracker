<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\SocialProviders;
use Illuminate\Http\RedirectResponse as IlluminateRedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Features;
use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

class SocialAuthController extends Controller
{
    /**
     * Redirect the guest to the OAuth provider's authorization screen.
     */
    public function redirect(string $provider): RedirectResponse
    {
        abort_unless(SocialProviders::isConfigured($provider), 404);

        $driver = $this->driver($provider);

        if ($provider === 'github' && $driver instanceof AbstractProvider) {
            $driver->scopes(['user:email']);
        }

        return $driver->redirect();
    }

    /**
     * Handle the OAuth provider callback and authenticate or register the user.
     */
    public function callback(Request $request, string $provider): RedirectResponse
    {
        abort_unless(SocialProviders::isConfigured($provider), 404);

        $providerLabel = $this->providerLabel($provider);

        if ($request->filled('error')) {
            return $this->redirectWithSocialError(
                "Sign-in with {$providerLabel} was cancelled. Try again or log in with your email and password."
            );
        }

        try {
            $socialUser = $this->driver($provider)->user();
        } catch (InvalidStateException) {
            return $this->redirectWithSocialError(
                "Your {$providerLabel} sign-in session expired. Try signing in again."
            );
        } catch (Throwable) {
            return $this->redirectWithSocialError(
                "We could not complete sign-in with {$providerLabel}. Try again or log in with your email and password."
            );
        }

        $providerId = trim($socialUser->getId());

        if ($providerId === '') {
            return $this->redirectWithSocialError(
                "We could not verify your {$providerLabel} account. Try again or log in with your email and password."
            );
        }

        $rawEmail = $socialUser->getEmail();
        $email = is_string($rawEmail) ? Str::lower(trim($rawEmail)) : '';

        if ($email === '' || ! $this->hasVerifiedEmail($provider, $socialUser)) {
            return $this->redirectWithSocialError(
                "Your {$providerLabel} account must have a verified email address. Verify it with {$providerLabel} and try again."
            );
        }

        $socialAccount = SocialAccount::query()
            ->with('user')
            ->where('provider', $provider)
            ->where('provider_id', $providerId)
            ->first();

        $user = $socialAccount?->user;

        if ($user === null) {
            $existingUser = User::query()
                ->where('email', $email)
                ->first();

            if ($existingUser !== null && $existingUser->password !== null) {
                return $this->redirectWithSocialError(
                    'This email already has an account. Log in with your password.'
                );
            }

            if ($existingUser !== null) {
                $existingUser->socialAccounts()->create([
                    'provider' => $provider,
                    'provider_id' => $providerId,
                ]);

                $user = $existingUser;
            } else {
                $name = $this->resolveName($socialUser, $email);

                /** @var User $user */
                $user = DB::transaction(static function () use ($name, $email, $provider, $providerId): User {
                    $createdUser = new User;
                    $createdUser->forceFill([
                        'name' => $name,
                        'email' => $email,
                        'password' => null,
                        'email_verified_at' => now(),
                    ])->save();

                    $createdUser->socialAccounts()->create([
                        'provider' => $provider,
                        'provider_id' => $providerId,
                    ]);

                    return $createdUser;
                });
            }
        }

        if (
            Features::enabled(Features::twoFactorAuthentication())
            && $user->hasEnabledTwoFactorAuthentication()
        ) {
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => false,
            ]);

            TwoFactorAuthenticationChallenged::dispatch($user);

            return to_route('two-factor.login');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * The provider's driver, told to send the visitor back to the address they are on. Building the
     * callback from APP_URL breaks on hosts that leave it unset (it falls back to localhost).
     */
    private function driver(string $provider): Provider
    {
        $driver = Socialite::driver($provider);

        if ($driver instanceof AbstractProvider) {
            $driver->redirectUrl(route('social.callback', $provider));
        }

        return $driver;
    }

    /**
     * Confirm that the OAuth provider returned a verified email address.
     */
    private function hasVerifiedEmail(string $provider, SocialiteUser $socialUser): bool
    {
        if ($provider === 'google') {
            if (! $socialUser instanceof AbstractUser) {
                return false;
            }

            return ($socialUser->getRaw()['email_verified'] ?? false) === true;
        }

        if ($socialUser instanceof AbstractUser && array_key_exists('email_verified', $socialUser->getRaw())) {
            return $socialUser->getRaw()['email_verified'] === true;
        }

        return true;
    }

    /**
     * Resolve a non-empty display name from the provider profile or email address.
     */
    private function resolveName(SocialiteUser $socialUser, string $email): string
    {
        $name = trim((string) ($socialUser->getName() ?? ''));

        if ($name !== '') {
            return $name;
        }

        $nickname = trim((string) ($socialUser->getNickname() ?? ''));

        if ($nickname !== '') {
            return $nickname;
        }

        return Str::before($email, '@');
    }

    /**
     * Return the human-readable label for a supported provider slug.
     */
    private function providerLabel(string $provider): string
    {
        return match ($provider) {
            'google' => 'Google',
            'github' => 'GitHub',
            default => ucfirst($provider),
        };
    }

    /**
     * Redirect back to the login screen with a social authentication error.
     */
    private function redirectWithSocialError(string $message): IlluminateRedirectResponse
    {
        return to_route('login')->withErrors([
            'social' => $message,
        ]);
    }
}

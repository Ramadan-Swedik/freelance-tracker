<?php

namespace App\Support;

class SocialProviders
{
    /**
     * Supported OAuth provider slugs in display order.
     *
     * @var list<string>
     */
    public const SUPPORTED = ['google', 'github'];

    /**
     * Return the list of supported providers whose client credentials are configured.
     *
     * @return list<string>
     */
    public static function configured(): array
    {
        return array_values(array_filter(
            self::SUPPORTED,
            static fn (string $provider): bool => self::isConfigured($provider)
        ));
    }

    /**
     * Determine whether a provider is supported and has non-empty credentials configured.
     */
    public static function isConfigured(string $provider): bool
    {
        if (! in_array($provider, self::SUPPORTED, true)) {
            return false;
        }

        $clientId = config("services.{$provider}.client_id");
        $clientSecret = config("services.{$provider}.client_secret");

        return is_string($clientId) && trim($clientId) !== ''
            && is_string($clientSecret) && trim($clientSecret) !== '';
    }
}

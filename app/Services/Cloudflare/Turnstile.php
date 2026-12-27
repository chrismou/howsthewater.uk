<?php

namespace App\Services\Cloudflare;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cloudflare Turnstile, the check that the contact form was filled in by a person: the widget on the page adds a
 * token to the form (`cf-turnstile-response`) and the server asks Cloudflare whether it is genuine, for this form
 * (the widget's `action`) and this site (the hostname it was solved on, from `services.turnstile.hostnames`). Tokens
 * last five minutes and work once. With no keys configured the widget is left out and every check passes, so the
 * form works in local development and tests without an account at Cloudflare; in production missing keys fail every
 * check and log an error, so a half-set server never leaves the form open. Anything that would refuse every visitor
 * (a wrong secret, Cloudflare out of reach) is logged at error, which reaches Rollbar.
 */
class Turnstile
{
    public const string FIELD = 'cf-turnstile-response';

    /**
     * Cloudflare's tokens are well under this; anything longer is not one.
     */
    public const int MAX_TOKEN_LENGTH = 2048;

    private const string VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /**
     * Cloudflare's published test secrets start this way; they answer for a dummy hostname and action.
     */
    private const string TEST_SECRET_PREFIX = '1x0000000000000000000000000000000';

    public static function isEnabled(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    public static function siteKey(): ?string
    {
        return self::isEnabled() ? config('services.turnstile.site_key') : null;
    }

    /**
     * Whether Cloudflare accepts the token for `$action`. A failure to reach Cloudflare counts as a failed check, so
     * the visitor is asked to try again rather than the form being left open.
     */
    public function passes(?string $token, string $action, ?string $ip): bool
    {
        if (! self::isEnabled()) {
            if (! app()->isProduction()) {
                return true;
            }

            Log::error('Turnstile keys are missing (TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY), so the contact form is refusing every message.');

            return false;
        }

        if (blank($token) || strlen($token) > self::MAX_TOKEN_LENGTH) {
            return false;
        }

        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(5)->post(self::VERIFY_URL, array_filter([
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ]));
        } catch (Throwable $exception) {
            Log::error('Turnstile could not be reached: '.$exception->getMessage());

            return false;
        }

        if (! $response->successful()) {
            Log::error("Turnstile answered {$response->status()}, so a contact form message was refused.");

            return false;
        }

        if ($response->json('success') !== true) {
            $errorCodes = array_filter((array) $response->json('error-codes'), is_string(...));

            // A secret Cloudflare rejects refuses every visitor, so it must be seen; a bad token is one visitor's.
            if (array_intersect($errorCodes, ['invalid-input-secret', 'missing-input-secret']) !== []) {
                Log::error('Turnstile rejected the secret key (TURNSTILE_SECRET_KEY), so the contact form is refusing every message.');
            }

            return false;
        }

        if (str_starts_with((string) config('services.turnstile.secret_key'), self::TEST_SECRET_PREFIX)) {
            return true;
        }

        if ($response->json('action') === $action && in_array($response->json('hostname'), self::hostnames(), true)) {
            return true;
        }

        Log::warning('A Turnstile token was solved for another form or site.', ['action' => $response->json('action'), 'hostname' => $response->json('hostname'), 'expected_hostnames' => self::hostnames()]);

        return false;
    }

    /**
     * The hostnames a token may have been solved on: `TURNSTILE_HOSTNAMES`, comma-separated, or the host of `APP_URL`.
     *
     * @return list<string>
     */
    public static function hostnames(): array
    {
        $configured = array_filter(array_map('trim', explode(',', (string) config('services.turnstile.hostnames'))));

        return array_values($configured !== [] ? $configured : array_filter([parse_url((string) config('app.url'), PHP_URL_HOST)]));
    }
}

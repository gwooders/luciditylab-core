<?php
namespace luciditylab\craftFormBuilder\services;

use Craft;
use craft\helpers\App;
use yii\base\Component;

/**
 * Cloudflare Turnstile: a free, privacy-friendly bot check that most people
 * never see. It's on for forms with spam protection enabled once the site has
 * TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY in its .env. The browser side
 * lives in the site's form script (frontend/src/js/components/form.js).
 */
class TurnstileService extends Component
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function getIsEnabled(): bool
    {
        return (bool)App::env('TURNSTILE_SITE_KEY') && (bool)App::env('TURNSTILE_SECRET_KEY');
    }

    public function getSiteKey(): ?string
    {
        return $this->getIsEnabled() ? (string)App::env('TURNSTILE_SITE_KEY') : null;
    }

    /**
     * Whether Cloudflare vouches for the token. If Cloudflare can't be
     * reached, the submission is let through (and logged) rather than lost.
     */
    public function verify(?string $token, ?string $ip): bool
    {
        if (!$token) {
            return false;
        }

        try {
            $response = Craft::createGuzzleClient(['timeout' => 5])->post(self::VERIFY_URL, [
                'form_params' => array_filter([
                    'secret' => App::env('TURNSTILE_SECRET_KEY'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]),
            ]);
            $result = json_decode((string)$response->getBody(), true);
        } catch (\Throwable $e) {
            Craft::warning("Form Builder: couldn't reach Turnstile, so a submission was let through: {$e->getMessage()}", __METHOD__);
            return true;
        }

        if (empty($result['success'])) {
            Craft::info('Form Builder: Turnstile turned down a submission (' . implode(', ', $result['error-codes'] ?? []) . ')', __METHOD__);
            return false;
        }

        return true;
    }
}

<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * hCaptcha verification for the registration form only. Active when HCAPTCHA_SITE_KEY and HCAPTCHA_SECRET are set.
 * With no keys configured (local development, tests) the check is skipped and the widget is not rendered.
 */
class Captcha
{
    public static function enabled(): bool
    {
        return (bool) (config('services.hcaptcha.site_key') && config('services.hcaptcha.secret'));
    }

    public static function passes(Request $r): bool
    {
        if (! self::enabled()) {
            return true;
        }
        $token = (string) $r->input('h-captcha-response');
        if ($token === '') {
            return false;
        }
        try {
            $res = Http::asForm()->timeout(5)->post('https://api.hcaptcha.com/siteverify', [
                'secret' => config('services.hcaptcha.secret'), 'response' => $token, 'remoteip' => $r->ip(),
                'sitekey' => config('services.hcaptcha.site_key'),
            ]);

            return $res->successful() && $res->json('success') === true;
        } catch (\Throwable) {
            return false;   // configured but unreachable: fail closed, the form can be retried
        }
    }
}

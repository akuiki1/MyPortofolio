<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Google reCAPTCHA v3 score check. Only wired up when
 * `portfolio.contact.recaptcha.enabled` is true, so local dev stays frictionless.
 */
class Recaptcha implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $secret = config('services.recaptcha.secret_key');

        if (blank($secret)) {
            Log::warning('reCAPTCHA is enabled but RECAPTCHA_SECRET_KEY is missing.');

            return;
        }

        $response = Http::asForm()
            ->timeout(5)
            ->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $secret,
                'response' => $value,
                'remoteip' => request()->ip(),
            ]);

        if ($response->failed()) {
            $fail(__('portfolio.contact.errors.captcha_unavailable'));

            return;
        }

        $body = $response->json();

        $passed = ($body['success'] ?? false)
            && ($body['score'] ?? 0) >= config('portfolio.contact.recaptcha.min_score', 0.5);

        if (! $passed) {
            $fail(__('portfolio.contact.errors.captcha'));
        }
    }
}

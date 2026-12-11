<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use ZxcvbnPhp\Zxcvbn;

/**
 * Server-side password policy: at least 12 characters, a zxcvbn score of 3 or more, and not present in
 * the Have I Been Pwned breach corpus. The breach check uses the k-anonymity range API, so only the
 * first five characters of the SHA-1 hash ever leave the server. If the service cannot be reached the
 * check is skipped (fail open) so that an outage elsewhere never locks people out of registering.
 */
class StrongPassword implements ValidationRule
{
    public const MIN_LENGTH = 12;

    public const MIN_SCORE = 3;

    /** @param  array<int, string>  $userInputs  Words from the form (name, email) that must not make up the password. */
    public function __construct(private array $userInputs = []) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;
        if (mb_strlen($value) < self::MIN_LENGTH) {
            $fail('The password must be at least '.self::MIN_LENGTH.' characters.');

            return;
        }
        $inputs = array_values(array_filter(array_map(fn ($v) => is_string($v) ? $v : null, $this->userInputs)));
        // zxcvbn is quadratic in length, so cap what it examines.
        $score = (new Zxcvbn)->passwordStrength(mb_substr($value, 0, 100), $inputs)['score'];
        if ($score < self::MIN_SCORE) {
            $fail('That password is too easy to guess. Use a longer phrase of several unrelated words, and avoid names, dates and common patterns.');

            return;
        }
        if ($this->isBreached($value)) {
            $fail('That password has appeared in a public data breach. Please choose a different one.');
        }
    }

    private function isBreached(string $password): bool
    {
        if (! config('saymha.check_breached_passwords', true)) {
            return false;
        }
        $hash = strtoupper(sha1($password));
        $prefix = substr($hash, 0, 5);
        $suffix = substr($hash, 5);
        try {
            $res = Http::timeout(3)->withHeaders(['Add-Padding' => 'true', 'User-Agent' => 'saymha-password-check'])
                ->get('https://api.pwnedpasswords.com/range/'.$prefix);
            if (! $res->successful()) {
                return false;
            }
            foreach (preg_split('/\r?\n/', $res->body()) as $line) {
                [$s, $count] = array_pad(explode(':', trim($line), 2), 2, '0');
                if (hash_equals($suffix, strtoupper($s)) && (int) $count > 0) {
                    return true;
                }
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }
}

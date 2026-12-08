<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Invisible spam protection for public forms — no annoying CAPTCHA for real customers:
 *  1. Honeypot: a hidden "website" field humans never fill in.
 *  2. Timing: forms submitted faster than a human could type are rejected.
 *  3. Rate limit: max N submissions per IP per 10 minutes.
 */
trait WithSpamProtection
{
    public string $website = '';

    #[Locked]
    public int $formStartedAt = 0;

    public function mountWithSpamProtection(): void
    {
        $this->formStartedAt = now()->getTimestamp();
    }

    protected function guardAgainstSpam(string $key, int $maxAttempts = 5): void
    {
        if (filled($this->website) || (now()->getTimestamp() - $this->formStartedAt) < 3) {
            throw ValidationException::withMessages(['form' => 'Something went wrong. Please try again.']);
        }

        $limiterKey = 'form:'.$key.':'.request()->ip();

        if (RateLimiter::tooManyAttempts($limiterKey, $maxAttempts)) {
            $minutes = (int) ceil(RateLimiter::availableIn($limiterKey) / 60);

            throw ValidationException::withMessages([
                'form' => "Too many requests. Please try again in {$minutes} minute(s), or call us directly.",
            ]);
        }

        RateLimiter::hit($limiterKey, 600);
    }
}

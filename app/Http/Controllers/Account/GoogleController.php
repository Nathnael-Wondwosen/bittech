<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Middleware\CustomerAuth;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * "Continue with Google" for customers. Shown only once GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET
 * are set. Google does not share a phone number, so a new account is asked for one next.
 */
class GoogleController extends Controller
{
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(): SymfonyRedirect
    {
        abort_unless(self::enabled(), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        if ($request->filled('error')) {
            return redirect()->route('account.login')->with('status', 'Google sign-in was cancelled.');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return $this->failed();
        }

        $email = Str::lower(trim((string) $google->getEmail()));

        // Only an address Google has checked may open or join an account.
        if ($email === '' || ! filter_var($google->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return $this->failed('Your Google account has no confirmed e-mail. Please sign up with your e-mail instead.');
        }

        $customer = Customer::where('google_id', $google->getId())->first()
            ?? Customer::where('email', $email)->first();

        if (! $customer) {
            $customer = new Customer(['name' => Str::limit(strip_tags((string) ($google->getName() ?: Str::before($email, '@'))), 120, ''), 'email' => $email]);
        } elseif (! $customer->google_id && $customer->password) {
            // E-mails are not checked at sign-up, so someone else may have registered this address first.
            // Google has now proved who owns it: the old password stops working, and its sessions end.
            $customer->password = null;
            $customer->remember_token = Str::random(60);
        }

        $customer->google_id = $google->getId();
        $customer->save();

        Auth::guard('customer')->login($customer, true);
        $request->session()->regenerate();
        $request->session()->put(CustomerAuth::HASH, (string) $customer->getAuthPassword());
        $customer->claimJustBooked();

        return redirect()->intended(route('account.home'));
    }

    private function failed(string $message = 'Google sign-in did not work. Please try again, or use your e-mail.'): RedirectResponse
    {
        return redirect()->route('account.login')->withErrors(['email' => $message]);
    }
}

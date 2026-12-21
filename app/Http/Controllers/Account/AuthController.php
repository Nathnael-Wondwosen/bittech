<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Middleware\CustomerAuth;
use App\Models\Customer;
use App\Support\PhoneNumber;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Register, sign in, sign out and reset a password, for customers only. */
class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('pages.account.register');
    }

    public function register(Request $request): RedirectResponse
    {
        // Honeypot: people never see this field.
        abort_if($request->filled('website'), 422);

        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', PhoneNumber::RULE],
            'email' => ['required', 'email:rfc', 'max:150', 'unique:customers,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], ['phone.regex' => 'Please enter a valid phone number, e.g. 0911 234 567.']);

        $customer = Customer::create([...$data, 'name' => strip_tags($data['name']), 'phone' => PhoneNumber::normalize($data['phone'])]);

        return $this->signIn($request, $customer, false);
    }

    public function showLogin(): View
    {
        return view('pages.account.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'max:150'], 'password' => ['required', 'string']]);
        $email = Str::lower(trim($data['email']));
        $key = 'customer-login:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        if (! Auth::guard('customer')->validate(['email' => $email, 'password' => $data['password']])) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => 'That e-mail and password do not match.']);
        }

        RateLimiter::clear($key);

        return $this->signIn($request, Customer::where('email', $email)->firstOrFail(), $request->boolean('remember'));
    }

    public function logout(Request $request): RedirectResponse
    {
        // Only the customer is signed out; a staff session in the same browser is left alone.
        Auth::guard('customer')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgot(): View
    {
        return view('pages.account.forgot-password');
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:150']]);
        Password::broker('customers')->sendResetLink(['email' => Str::lower($data['email'])]);

        // The same answer whether or not the account exists.
        return back()->with('status', 'If there is an account for that e-mail, we have sent a link to set a new password.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('pages.account.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::broker('customers')->reset($data, function (Customer $customer, string $password) {
            $customer->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($customer));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This link is no longer valid. Please ask for a new one.']);
        }

        return redirect()->route('account.login')->with('status', 'Your password is changed. Please sign in.');
    }

    private function signIn(Request $request, Customer $customer, bool $remember): RedirectResponse
    {
        Auth::guard('customer')->login($customer, $remember);
        $request->session()->regenerate();
        $request->session()->put(CustomerAuth::HASH, (string) $customer->getAuthPassword());
        $customer->claimJustBooked();

        return redirect()->intended(route('account.home'));
    }
}

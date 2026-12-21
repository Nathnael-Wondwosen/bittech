<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * "customer" pages need a signed-in customer, "customer:guest" pages need none.
 * Laravel's own auth middleware is not used: it would make "customer" the default guard,
 * and the activity log would then record a customer's id as if it were a staff member's.
 */
class CustomerAuth
{
    public const HASH = 'customer_password_hash';

    public function handle(Request $request, Closure $next, string $mode = 'auth'): Response
    {
        $signedIn = Auth::guard('customer')->check();

        // A session opened before the password was changed or reset is no longer trusted.
        if ($signedIn) {
            $hash = (string) Auth::guard('customer')->user()->getAuthPassword();

            if (! hash_equals((string) $request->session()->get(self::HASH, $hash), $hash)) {
                Auth::guard('customer')->logoutCurrentDevice();
                $request->session()->forget(self::HASH);
                $signedIn = false;
            } else {
                $request->session()->put(self::HASH, $hash);
            }
        }

        if ($mode === 'guest' && $signedIn) {
            return redirect()->route('account.home');
        }

        if ($mode === 'auth' && ! $signedIn) {
            return redirect()->guest(route('account.login'));
        }

        if ($mode === 'auth' && blank(Auth::guard('customer')->user()->phone)
            && ! $request->routeIs('account.profile', 'account.profile.update', 'account.logout', 'account.destroy')) {
            return redirect()->route('account.profile')->with('status', 'Please add your phone number, so we can confirm your bookings.');
        }

        $response = $next($request);
        // Account pages must not come back from the browser cache after signing out.
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}

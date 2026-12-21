<?php

namespace App\Http\Controllers\Account;

use App\Actions\Bookings\TransitionBooking;
use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Middleware\CustomerAuth;
use App\Models\Booking;
use App\Models\Customer;
use App\Notifications\BookingCancelledByCustomer;
use App\Support\Notify;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

/** A signed-in customer's own bookings and details. Every query starts from their account. */
class AccountController extends Controller
{
    public function index(): View
    {
        $bookings = $this->customer()->bookings()->with('vehicle.media', 'vehicle.category')->latest('pickup_date')->get();
        [$open, $past] = $bookings->partition(fn (Booking $b) => in_array($b->status, BookingStatus::blocking(), true));

        return view('pages.account.home', ['customer' => $this->customer(), 'open' => $open->sortBy('pickup_date'), 'past' => $past]);
    }

    /** Adds a booking made without signing in: reference and phone must both match. */
    public function claim(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('claim', [
            'reference' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:30'],
        ], [], ['reference' => 'booking reference']);

        $key = 'booking-claim:'.$this->customer()->id;
        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw ValidationException::withMessages(['reference' => 'Too many attempts. Please try again later, or call us.'])->errorBag('claim');
        }

        $booking = Booking::query()->where('reference', Str::upper(preg_replace('/\s+/', '', $data['reference'])))->first();

        if (! $booking || ! PhoneNumber::same($booking->customer_phone, $data['phone'])
            || ($booking->customer_id && $booking->customer_id !== $this->customer()->id)) {
            RateLimiter::hit($key, 600);

            throw ValidationException::withMessages(['reference' => 'We could not find a booking with that reference and phone number.'])->errorBag('claim');
        }

        // Saved quietly: linking is not a change staff need to see in the activity log.
        $booking->customer_id = $this->customer()->id;
        $booking->saveQuietly();

        return back()->with('status', "Booking {$booking->reference} is now in your account.");
    }

    public function cancel(Booking $booking, TransitionBooking $transition): RedirectResponse
    {
        abort_unless($booking->customer_id === $this->customer()->id, 404);

        try {
            $transition($booking, BookingStatus::Cancelled, 'by the customer online');
        } catch (InvalidArgumentException) {
            return back()->with('status', 'This booking can no longer be cancelled online. Please call us.');
        }

        Notify::office(new BookingCancelledByCustomer($booking->loadMissing('vehicle')));

        return back()->with('status', "Booking {$booking->reference} is cancelled.");
    }

    public function profile(): View
    {
        return view('pages.account.profile', ['customer' => $this->customer()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validateWithBag('details', [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', PhoneNumber::RULE],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('customers')->ignore($this->customer()->id)],
            'current_password' => [Rule::requiredIf($request->input('email') !== $this->customer()->email && filled($this->customer()->password)), 'nullable', 'current_password:customer'],
        ], ['current_password.required' => 'Enter your password to change your e-mail.']);

        $this->customer()->update([
            'name' => strip_tags($data['name']),
            'phone' => PhoneNumber::normalize($data['phone']),
            'email' => $data['email'],
        ]);

        return back()->with('status', 'Your details are saved.');
    }

    public function password(Request $request): RedirectResponse
    {
        // An account opened with Google has no password yet: it may set one without the old one.
        $data = $request->validateWithBag('password', [
            'current_password' => filled($this->customer()->password) ? ['required', 'current_password:customer'] : ['nullable'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        // A new remember token too, so "keep me signed in" cookies elsewhere stop working.
        $this->customer()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();
        $request->session()->put(CustomerAuth::HASH, (string) $this->customer()->getAuthPassword());

        return back()->with('status', 'Your password is changed.');
    }

    /** Deletes the account. Booking records stay with the office, no longer linked to anyone. */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('destroy', filled($this->customer()->password)
            ? ['current_password' => ['required', 'current_password:customer']]
            : ['confirm' => ['accepted']], ['confirm.accepted' => 'Tick the box to confirm.']);
        $customer = $this->customer();

        Auth::guard('customer')->logout();
        $customer->delete();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function customer(): Customer
    {
        return Auth::guard('customer')->user();
    }
}

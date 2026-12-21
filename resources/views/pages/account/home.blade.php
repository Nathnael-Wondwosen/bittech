<x-account.shell title="My bookings" :subtitle="'Welcome, '.$customer->name.'.'" :narrow="false">
    <x-account.tabs />
    <div class="grid grid-cols-1 gap-10 lg:grid-cols-[1.7fr_1fr]">
        <div class="space-y-4">
            @forelse ($open as $booking)
                <x-account.booking :booking="$booking" />
            @empty
                <div class="card p-8 text-center">
                    <p class="font-extrabold text-navy-900">No upcoming bookings</p>
                    <p class="mt-1 text-sm text-ink-500">When you book a car while signed in, it appears here.</p>
                    <a href="{{ route('vehicles.index') }}" class="btn btn-primary mt-5">Browse cars</a>
                </div>
            @endforelse

            @if ($past->isNotEmpty())
                <h2 class="pt-6 text-xl font-extrabold text-navy-900">Past bookings</h2>
                @foreach ($past as $booking)
                    <x-account.booking :booking="$booking" />
                @endforeach
            @endif
        </div>

        <aside>
            <form method="post" action="{{ route('account.bookings.claim') }}" class="card grid gap-4 p-6">
                @csrf
                <div>
                    <h2 class="font-extrabold text-navy-900">Add an earlier booking</h2>
                    <p class="mt-1 text-sm text-ink-500">Booked before signing up? Enter its reference and the phone number used.</p>
                </div>
                <x-account.field bag="claim" name="reference" label="Booking reference" placeholder="BT-0000-XXXX" required />
                <x-account.field bag="claim" name="phone" label="Phone number" type="tel" :value="$customer->phone" required />
                <button class="btn btn-navy w-full">Add booking</button>
            </form>
        </aside>
    </div>
</x-account.shell>

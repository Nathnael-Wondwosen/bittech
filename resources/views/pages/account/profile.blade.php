<x-account.shell title="My details">
    <x-account.tabs />
    <div class="grid gap-6">
        <form method="post" action="{{ route('account.profile.update') }}" class="card grid gap-5 p-6 sm:p-8">
            @csrf
            <x-account.field bag="details" name="name" label="Full name" :value="$customer->name" required />
            <x-account.field bag="details" name="phone" label="Phone number" type="tel" :value="$customer->phone" required />
            <x-account.field bag="details" name="email" label="E-mail" type="email" :value="$customer->email" required />
            @if ($customer->password)
                <x-account.field bag="details" name="current_password" label="Password (only needed to change your e-mail)" type="password" autocomplete="current-password" />
            @endif
            <button class="btn btn-primary w-full">Save details</button>
        </form>

        <form method="post" action="{{ route('account.password') }}" class="card grid gap-5 p-6 sm:p-8">
            @csrf
            <h2 class="font-extrabold text-navy-900">{{ $customer->password ? 'Change password' : 'Set a password' }}</h2>
            @if ($customer->password)
                <x-account.field bag="password" name="current_password" label="Current password" type="password" autocomplete="current-password" required />
            @else
                <p class="-mt-2 text-sm text-ink-500">You sign in with Google. A password lets you sign in with your e-mail too.</p>
            @endif
            <x-account.field bag="password" name="password" label="New password" type="password" autocomplete="new-password" required />
            <x-account.field bag="password" name="password_confirmation" label="Repeat new password" type="password" autocomplete="new-password" required />
            <button class="btn btn-navy w-full">Change password</button>
        </form>

        <details class="card p-6" @if ($errors->getBag('destroy')->any()) open @endif>
            <summary class="cursor-pointer font-bold text-red-700">Delete my account</summary>
            <form method="post" action="{{ route('account.destroy') }}" class="mt-4 grid gap-4">
                @csrf
                <p class="text-sm text-ink-600">Your sign-in is removed. Booking records stay with our office.</p>
                @if ($customer->password)
                    <x-account.field bag="destroy" name="current_password" label="Your password" type="password" autocomplete="current-password" required />
                @else
                    <label class="flex items-center gap-2 text-sm text-ink-700"><input type="checkbox" name="confirm" value="1" class="size-4 accent-brand-600"> Yes, delete my account</label>
                    @error('confirm', 'destroy') <p class="field-error">{{ $message }}</p> @enderror
                @endif
                <button class="btn btn-outline w-full">Delete account</button>
            </form>
        </details>
    </div>
</x-account.shell>

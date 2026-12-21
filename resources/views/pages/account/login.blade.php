<x-account.auth tab="login" title="Welcome back" subtitle="Sign in to see your bookings.">
    <x-account.google />
    <form method="post" action="{{ route('account.login') }}" class="grid gap-4" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false">
        @csrf
        <x-account.field name="email" label="E-mail" type="email" icon="heroicon-o-envelope" autocomplete="email" placeholder="you@example.com" required />
        <x-account.field name="password" label="Password" type="password" icon="heroicon-o-lock-closed" autocomplete="current-password" required />
        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <label class="flex items-center gap-2 text-ink-700"><input type="checkbox" name="remember" value="1" class="size-4 accent-brand-600"> Keep me signed in</label>
            <a href="{{ route('account.password.request') }}" class="font-semibold text-brand-600">Forgot password?</a>
        </div>
        <div class="mt-2">
            <button class="btn btn-primary btn-lg w-full" :disabled="busy">
            <svg x-show="busy" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            Sign in
        </button>
        </div>
    </form>
    <div class="mt-7 flex items-center gap-3 text-xs font-semibold text-ink-400"><span class="h-px flex-1 bg-ink-100"></span>OR<span class="h-px flex-1 bg-ink-100"></span></div>
    <a href="{{ route('booking.lookup') }}" class="btn btn-outline mt-5 w-full"><x-heroicon-o-magnifying-glass class="size-4" /> Check one booking by its reference</a>
</x-account.auth>

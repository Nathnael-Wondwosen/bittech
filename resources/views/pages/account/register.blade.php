<x-account.auth tab="register" title="Create your account" subtitle="It takes a minute. You can still book without one.">
    <x-account.google />
    <form method="post" action="{{ route('account.register') }}" class="grid gap-4 sm:grid-cols-2" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false">
        @csrf
        <x-account.field name="name" label="Full name" icon="heroicon-o-user" autocomplete="name" placeholder="Abebe Kebede" required />
        <x-account.field name="phone" label="Phone number" type="tel" icon="heroicon-o-phone" autocomplete="tel" placeholder="09XX XXX XXX" required />
        <x-account.field name="email" label="E-mail" type="email" icon="heroicon-o-envelope" autocomplete="email" placeholder="you@example.com" class="sm:col-span-2" required />
        <x-account.field name="password" label="Password" type="password" icon="heroicon-o-lock-closed" autocomplete="new-password" minlength="8" hint="At least 8 characters" required />
        <x-account.field name="password_confirmation" label="Repeat password" type="password" icon="heroicon-o-lock-closed" autocomplete="new-password" minlength="8" required />
        <div class="absolute -left-[9999px]" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
        <div class="mt-2 sm:col-span-2">
            <button class="btn btn-primary btn-lg w-full" :disabled="busy">
            <svg x-show="busy" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            Create account
        </button>
        </div>
        <p class="text-center text-xs text-ink-500 sm:col-span-2">By creating an account you agree to our <a href="{{ route('privacy') }}" class="font-semibold underline">privacy policy</a>.</p>
    </form>
</x-account.auth>

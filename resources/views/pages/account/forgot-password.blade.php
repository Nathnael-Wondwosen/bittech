<x-account.auth title="Forgot your password?" subtitle="Enter your e-mail and we will send you a link to set a new one.">
    <form method="post" action="{{ route('account.password.email') }}" class="grid gap-4" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false">
        @csrf
        <x-account.field name="email" label="E-mail" type="email" icon="heroicon-o-envelope" autocomplete="email" placeholder="you@example.com" required />
        <button class="btn btn-primary btn-lg w-full" :disabled="busy">
            <svg x-show="busy" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            Send the link
        </button>
        <p class="text-center text-sm"><a href="{{ route('account.login') }}" class="font-semibold text-brand-600">Back to sign in</a></p>
    </form>
</x-account.auth>

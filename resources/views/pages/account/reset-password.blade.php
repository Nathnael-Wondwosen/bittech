<x-account.auth title="Set a new password" subtitle="Choose at least 8 characters.">
    <form method="post" action="{{ route('account.password.update') }}" class="grid gap-4" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-account.field name="email" label="E-mail" type="email" icon="heroicon-o-envelope" :value="$email" autocomplete="email" required />
        <x-account.field name="password" label="New password" type="password" icon="heroicon-o-lock-closed" autocomplete="new-password" minlength="8" required />
        <x-account.field name="password_confirmation" label="Repeat new password" type="password" icon="heroicon-o-lock-closed" autocomplete="new-password" minlength="8" required />
        <button class="btn btn-primary btn-lg w-full" :disabled="busy">
            <svg x-show="busy" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            Save password
        </button>
    </form>
</x-account.auth>

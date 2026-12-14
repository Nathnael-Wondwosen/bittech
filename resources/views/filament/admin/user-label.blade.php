{{-- Name and role beside the avatar; clicking it opens the same account menu as the avatar. --}}
@if ($user = filament()->auth()->user())
    <button type="button" class="admin-user-label"
            x-on:click="$el.parentElement.querySelector('.fi-user-menu-trigger')?.click()">
        <span class="admin-user-label-name">{{ filament()->getUserName($user) }}</span>
        <span class="admin-user-label-role">{{ $user->role?->getLabel() ?? 'Staff' }}</span>
    </button>
@endif

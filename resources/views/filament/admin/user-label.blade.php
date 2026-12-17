{{--
    Name and role beside the avatar; clicking it opens the same account menu as the avatar.
    Filament's dropdown opens on mousedown, so the label forwards a mousedown to the avatar's trigger (keyboard Enter/Space
    arrive as a click with detail 0 and are forwarded too). .stop keeps the label's own events from reaching the page,
    which Filament would read as a click outside the menu and close it again.
--}}
@if ($user = filament()->auth()->user())
    <button type="button" class="admin-user-label"
            x-data="{ open() { $el.parentElement.querySelector('.fi-user-menu .fi-dropdown-trigger')?.dispatchEvent(new MouseEvent('mousedown', { bubbles: true, button: 0 })) } }"
            x-on:mousedown.stop="$event.button === 0 && open()"
            x-on:click.stop="$event.detail === 0 && open()">
        <span class="admin-user-label-name">{{ filament()->getUserName($user) }}</span>
        <span class="admin-user-label-role">{{ $user->role?->getLabel() ?? 'Staff' }}</span>
    </button>
@endif

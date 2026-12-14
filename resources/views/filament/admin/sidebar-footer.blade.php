{{-- Bottom of the sidebar: open the public website in a new tab. --}}
<div class="admin-sidebar-footer">
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="admin-sidebar-footer-link"
       x-tooltip="! $store.sidebar.isOpen ? { content: 'View website', theme: $store.theme, placement: 'right' } : null">
        <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" class="size-5 shrink-0" />
        <span x-show="$store.sidebar.isOpen">View website</span>
    </a>
</div>

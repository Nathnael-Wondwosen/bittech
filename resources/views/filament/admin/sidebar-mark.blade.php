{{-- Brand icon shown in place of the logo while the sidebar is collapsed on desktop. --}}
<a href="{{ filament()->getHomeUrl() }}" x-show="! $store.sidebar.isOpen" x-cloak class="admin-sidebar-mark" aria-label="{{ filament()->getBrandName() }}">
    <img src="{{ asset('images/brand/mark.svg') }}" alt="" width="40" height="40">
</a>

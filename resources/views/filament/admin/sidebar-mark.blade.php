{{-- Small brand tile shown in place of the logo while the sidebar is collapsed on desktop. --}}
<a href="{{ filament()->getHomeUrl() }}" x-show="! $store.sidebar.isOpen" x-cloak class="admin-sidebar-mark" aria-label="{{ filament()->getBrandName() }}">
    {{ str(filament()->getBrandName())->substr(0, 1) }}
</a>

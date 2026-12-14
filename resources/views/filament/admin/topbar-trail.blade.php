{{-- Where you are: the sidebar section, then the page (e.g. "Fleet / Vehicles"). --}}
@php
    $section = null;
    $page = null;

    foreach (filament()->getNavigation() as $group) {
        foreach ($group->getItems() as $item) {
            if ($item->isActive()) {
                $section = $group->getLabel();
                $page = $item->getLabel();
                break 2;
            }
        }
    }
@endphp

@if ($page)
    <nav class="admin-topbar-trail" aria-label="Current page">
        <span class="admin-topbar-trail-section">{{ $section ?? 'Admin' }}</span>
        <span class="admin-topbar-trail-sep" aria-hidden="true">/</span>
        <span class="admin-topbar-trail-page">{{ $page }}</span>
    </nav>
@endif

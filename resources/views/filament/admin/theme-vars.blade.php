{{-- Website → Appearance, applied to the admin panel. Values come from Theme::sanitize(), so printing them raw is safe. --}}
@if ($fonts = \App\Support\Theme\AdminTheme::fontEntries())
    @vite($fonts)
@endif
<style id="admin-theme-vars">{!! \App\Support\Theme\AdminTheme::css() !!}</style>

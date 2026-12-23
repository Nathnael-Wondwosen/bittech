{{-- In the admin panel Filament turns the icon components off, and the website header needs them:
     there the page stands on its own, with a way back to the dashboard. --}}
@php($inAdmin = request()->is('admin', 'admin/*'))
<x-layouts.app title="Page not found" noindex :bare="$inAdmin">
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-navy-50 to-white"></div>
        <div class="pointer-events-none absolute inset-0 bg-grid mask-fade-b opacity-50"></div>
        <div class="container-x relative flex flex-col items-center py-20 text-center sm:py-28">
            <div class="w-64 sm:w-80"><x-vehicle-illustration class="animate-float" /></div>
            <p class="mt-8 text-sm font-bold tracking-wider text-brand-700 uppercase">Error 404</p>
            <h1 class="mt-3 text-4xl font-extrabold tracking-tight text-ink-950 sm:text-5xl">Wrong turn</h1>
            <p class="mt-4 max-w-md text-lg text-ink-600">The page you're looking for has moved or no longer exists. Let's get you back on the road.</p>
            <div class="mt-10 flex flex-col gap-3 sm:flex-row">
                @if ($inAdmin)
                    <a href="{{ url('/admin') }}" class="btn btn-primary btn-lg">Back to the dashboard</a>
                @else
                    <a href="{{ route('vehicles.index') }}" class="btn btn-primary btn-lg">Browse vehicles</a>
                @endif
                <a href="{{ route('home') }}" class="btn btn-light btn-lg">Go home</a>
            </div>
        </div>
    </section>
</x-layouts.app>

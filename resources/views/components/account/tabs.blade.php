<div class="mb-8 flex flex-wrap items-center gap-2">
    <a href="{{ route('account.home') }}" @class(['btn btn-sm', request()->routeIs('account.home') ? 'btn-navy' : 'btn-outline'])>My bookings</a>
    <a href="{{ route('account.profile') }}" @class(['btn btn-sm', request()->routeIs('account.profile') ? 'btn-navy' : 'btn-outline'])>My details</a>
    <form method="post" action="{{ route('account.logout') }}" class="ml-auto">
        @csrf
        <button class="btn btn-ghost btn-sm"><x-heroicon-o-arrow-right-start-on-rectangle class="size-4" /> Sign out</button>
    </form>
</div>

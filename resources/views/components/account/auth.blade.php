@props(['title', 'subtitle' => null, 'tab' => null])
{{-- Frame of the sign-in, sign-up and password pages: its own full screen, without the website's
     header and footer. A brand panel sits beside the form on wide screens. --}}
<x-layouts.app :title="$title" noindex bare>
    <div class="grid min-h-dvh bg-white lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1fr)]">
        <aside class="relative isolate hidden lg:block">
            <x-photo path="images/slides/addis-sunset-crane.jpg" sizes="(min-width: 1024px) 50vw, 100vw" alt="" loading="lazy" decoding="async" class="absolute inset-0 -z-20 size-full object-cover" />
            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-navy-900 via-navy-900/85 to-navy-900/60"></div>

            <div class="sticky top-0 flex h-dvh flex-col justify-between gap-8 overflow-y-auto p-10 text-white xl:p-14">
                <a href="{{ route('home') }}" class="w-fit" aria-label="{{ \App\Support\Brand::NAME }}, home">
                    <x-logo :on-dark="true" class="h-12 w-auto" />
                </a>

                <div class="max-w-md">
                    <p class="text-4xl leading-tight font-extrabold text-balance">Your bookings, in one place.</p>
                    <ul class="mt-10 grid gap-5">
                        @foreach ([
                            ['heroicon-o-clock', 'Follow the status', 'See when your request is confirmed.'],
                            ['heroicon-o-bolt', 'Book faster', 'Your details are filled in for you.'],
                            ['heroicon-o-x-circle', 'Stay in control', 'Cancel online any time before pickup.'],
                        ] as [$icon, $head, $text])
                            <li class="flex gap-4">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/15">
                                    <x-dynamic-component :component="$icon" class="size-5" />
                                </span>
                                <span>
                                    <span class="block text-sm font-bold">{{ $head }}</span>
                                    <span class="block text-sm text-white/65">{{ $text }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="text-xs text-white/50">&copy; {{ date('Y') }} {{ setting('company_name') }}</p>
            </div>
        </aside>

        <div class="flex min-w-0 flex-col">
            <div class="flex items-center justify-between gap-4 px-5 pt-5 sm:px-8 lg:justify-end">
                <a href="{{ route('home') }}" class="min-w-0 lg:hidden" aria-label="{{ \App\Support\Brand::NAME }}, home">
                    <x-logo :inline="true" class="h-auto w-full max-w-44 sm:max-w-52" />
                </a>
                <a href="{{ route('home') }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-2 text-sm font-semibold text-ink-600 ring-1 ring-ink-200 transition hover:text-brand-600">
                    <x-heroicon-m-arrow-left class="size-4" /> <span class="hidden sm:inline">Back to website</span><span class="sm:hidden">Home</span>
                </a>
            </div>

            <div class="flex flex-1 items-center justify-center px-5 py-8 sm:px-8">
                <div class="w-full max-w-md">
                @if ($tab)
                    <nav class="mb-7 grid grid-cols-2 gap-1 rounded-full bg-navy-50 p-1" aria-label="Sign in or create an account">
                        @foreach (['login' => 'Sign in', 'register' => 'Create account'] as $name => $label)
                            <a href="{{ route('account.'.$name) }}" @if ($tab === $name) aria-current="page" @endif
                               @class(['rounded-full py-2.5 text-center text-sm font-bold transition', 'bg-white text-navy-900 shadow-sm' => $tab === $name, 'text-ink-500 hover:text-navy-900' => $tab !== $name])>{{ $label }}</a>
                        @endforeach
                    </nav>
                @endif

                <h1 class="text-xl font-extrabold text-balance text-navy-900 min-[360px]:text-2xl sm:text-3xl">{{ $title }}</h1>
                @if ($subtitle) <p class="mt-2 text-sm text-ink-500">{{ $subtitle }}</p> @endif

                @if (session('status'))
                    <p role="status" class="mt-5 rounded-2xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800 ring-1 ring-emerald-200">{{ session('status') }}</p>
                @endif

                    <div class="mt-6">{{ $slot }}</div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>

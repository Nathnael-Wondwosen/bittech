{{-- Dashboard → Team activity: a compact timeline of the newest audit-log entries. --}}
@php
    $dots = [
        'created' => 'bg-emerald-500',
        'deleted' => 'bg-red-500',
        'status' => 'bg-sky-500',
        'login' => 'bg-gray-400',
        'updated' => 'bg-amber-500',
    ];
@endphp

<x-filament-widgets::widget>
    <x-filament::section icon="heroicon-o-clipboard-document-list" compact>
        <x-slot name="heading">Team activity</x-slot>
        <x-slot name="description">Who changed what, newest first.</x-slot>
        <x-slot name="afterHeader">
            <x-filament::link :href="$url" icon="heroicon-m-arrow-right" icon-position="after" size="sm" wire:navigate.hover>
                Full log
            </x-filament::link>
        </x-slot>

        @if ($entries->isEmpty())
            <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">Nothing recorded yet.</p>
        @else
            <ol class="grid gap-x-8 md:grid-cols-2">
                @foreach ($entries as $entry)
                    <li class="relative flex gap-3 py-2.5 pl-1">
                        <span class="relative flex size-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-[11px] font-bold text-gray-700 ring-2 ring-white dark:bg-white/10 dark:text-gray-200 dark:ring-gray-900">
                            {{ $entry['initials'] }}
                            <span @class(['absolute -right-0.5 -bottom-0.5 size-2.5 rounded-full ring-2 ring-white dark:ring-gray-900', $dots[$entry['event']] ?? 'bg-gray-400'])></span>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-gray-700 dark:text-gray-300">
                                <span class="font-semibold text-gray-950 dark:text-white">{{ $entry['who'] }}</span>
                                {{ $entry['sentence'] }}
                            </p>
                            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-gray-500 dark:text-gray-400">
                                <time datetime="{{ $entry['when']->toIso8601String() }}" title="{{ $entry['when']->format('j M Y, H:i') }}">{{ $entry['when']->diffForHumans() }}</time>
                                @if ($entry['detail'])
                                    <span class="truncate">· {{ $entry['detail'] }}</span>
                                @endif
                            </p>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

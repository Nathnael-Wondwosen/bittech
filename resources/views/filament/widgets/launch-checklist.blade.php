<x-filament-widgets::widget>
    <x-filament::section icon="heroicon-o-rocket-launch" icon-color="primary" collapsible>
        <x-slot name="heading">Ready to launch? {{ $done }} of {{ $total }} done</x-slot>
        <x-slot name="description">Finish these so the website looks complete and every booking reaches you. This card disappears when everything is done.</x-slot>

        <div class="mb-5 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
            <div class="h-full rounded-full bg-gradient-to-r from-primary-600 to-info-700 transition-all" style="width: {{ $total ? round($done / $total * 100) : 0 }}%"></div>
        </div>

        <ul class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($checks as $check)
                <li @class([
                    'flex gap-3 rounded-xl p-3.5 ring-1',
                    'bg-emerald-50/60 ring-emerald-200 dark:bg-emerald-500/5 dark:ring-emerald-500/20' => $check['done'],
                    'bg-white ring-gray-200 dark:bg-white/5 dark:ring-white/10' => ! $check['done'],
                ])>
                    @if ($check['done'])
                        <x-filament::icon icon="heroicon-s-check-circle" class="size-5 shrink-0 text-emerald-600" />
                    @elseif ($check['important'])
                        <x-filament::icon icon="heroicon-s-exclamation-circle" class="size-5 shrink-0 text-primary-600" />
                    @else
                        <x-filament::icon icon="heroicon-o-minus-circle" class="size-5 shrink-0 text-gray-400" />
                    @endif
                    <div class="min-w-0">
                        <p @class(['text-sm font-semibold', 'text-gray-500 line-through decoration-gray-300' => $check['done'], 'text-gray-950 dark:text-white' => ! $check['done']])>
                            {{ $check['label'] }}
                        </p>
                        @unless ($check['done'])
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $check['hint'] }}</p>
                            @if ($check['url'])
                                <a href="{{ $check['url'] }}" wire:navigate.hover class="mt-1.5 inline-block text-xs font-semibold text-primary-600 hover:underline">Fix it &rarr;</a>
                            @endif
                        @endunless
                    </div>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>

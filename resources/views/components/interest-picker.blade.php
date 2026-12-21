{{--
    "Service or vehicle of interest" picker: searchable, with service icons and vehicle photos.
    A panel under the field on wider screens, a bottom sheet on phones.
    Bound to the Livewire property `interest` ("general", "service:ID" or "vehicle:ID").
--}}
@props(['services', 'vehicles', 'invalid' => false])

@php
    $groups = [
        '' => [['value' => 'general', 'label' => 'General inquiry', 'note' => 'Not sure yet, or something else', 'icon' => 'heroicon-o-chat-bubble-left-ellipsis', 'image' => null]],
        'Services' => $services->map(fn ($s) => ['value' => 'service:'.$s->id, 'label' => $s->title, 'note' => null, 'icon' => $s->icon ?: 'heroicon-o-briefcase', 'image' => null])->all(),
        'Vehicles' => $vehicles->map(fn ($v) => ['value' => 'vehicle:'.$v->id, 'label' => trim("{$v->make} {$v->model}"), 'note' => (string) $v->year, 'icon' => 'heroicon-o-truck', 'image' => $v->coverUrl('thumb')])->all(),
    ];
    $labels = collect($groups)->flatten(1)->mapWithKeys(fn ($o) => [$o['value'] => trim($o['label'].' '.($o['value'] !== 'general' ? $o['note'] : ''))]);
@endphp

<div class="relative"
     x-data="{
         open: false,
         query: '',
         value: $wire.entangle('interest'),
         labels: @js($labels),
         matches(text) { return text.toLowerCase().includes(this.query.trim().toLowerCase()) },
         options() { return [...this.$refs.list.querySelectorAll('[role=option]')].filter((el) => el.offsetParent !== null) },
         show() {
             this.open = true
             this.query = ''
             this.$nextTick(() => {
                 this.$refs.list.querySelector('[aria-selected=true]')?.scrollIntoView({ block: 'nearest' })
                 // Phones keep the keyboard closed until the search box is tapped.
                 if (window.matchMedia('(min-width: 640px)').matches) this.$refs.search.focus()
                 if (window.matchMedia('(min-width: 640px)').matches) this.$refs.panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' })
             })
         },
         close() {
             if (! this.open) return
             this.open = false
             this.$nextTick(() => this.$refs.button.focus())
         },
         pick(value) { this.value = value; this.close() },
         move(step) {
             const list = this.options()
             if (! list.length) return
             const i = list.indexOf(document.activeElement)
             list[i < 0 ? (step > 0 ? 0 : list.length - 1) : (i + step + list.length) % list.length].focus()
         },
     }"
     @keydown.escape.prevent.stop="close()">
    <button type="button" id="c-interest" x-ref="button" @click="open ? close() : show()" aria-haspopup="listbox" :aria-expanded="open.toString()"
            @class(['input flex items-center justify-between gap-3 text-left', 'input-error' => $invalid])>
        <span class="truncate" x-text="labels[value] ?? labels.general">{{ $labels['general'] }}</span>
        <x-heroicon-m-chevron-down class="size-5 shrink-0 text-ink-400 transition" ::class="open && 'rotate-180'" />
    </button>

    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[60] bg-navy-950/50 sm:hidden" @click="close()" aria-hidden="true"></div>

    <div x-show="open" x-cloak x-ref="panel" @click.outside="if (! $refs.button.contains($event.target)) open = false"
         x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-3"
         x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="opacity-0 translate-y-3"
         @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)"
         class="fixed inset-x-0 bottom-0 z-[61] flex max-h-[80svh] flex-col rounded-t-3xl bg-white pb-[env(safe-area-inset-bottom)] shadow-lift ring-1 ring-navy-100
                sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:bottom-auto sm:mt-2 sm:max-h-96 sm:w-[max(100%,22rem)] sm:rounded-2xl sm:pb-0">
        <div class="flex items-center gap-2 border-b border-navy-100 p-3">
            <label class="relative flex-1">
                <span class="sr-only">Search services and vehicles</span>
                <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-400" />
                <input type="search" x-ref="search" x-model="query" placeholder="Search…" autocomplete="off" @keydown.enter.prevent="options()[0]?.click()"
                       class="w-full rounded-xl border-0 bg-navy-50 py-2.5 pr-3 pl-9 text-sm text-ink-900 focus:ring-2 focus:ring-brand-500 focus:outline-none">
            </label>
            <button type="button" @click="close()" class="flex size-10 shrink-0 items-center justify-center rounded-full text-ink-500 hover:bg-navy-50 sm:hidden" aria-label="Close">
                <x-heroicon-o-x-mark class="size-5" />
            </button>
        </div>

        <div x-ref="list" role="listbox" aria-label="Service or vehicle of interest" class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-2">
            @foreach ($groups as $group => $options)
                <div x-show="@js(collect($options)->map(fn ($o) => $o['label'].' '.$o['note'])->implode(' | ')).split(' | ').some((t) => matches(t))">
                    @if ($group)
                        <p class="px-3 pt-4 pb-1.5 text-[11px] font-bold tracking-[0.16em] text-ink-400 uppercase" aria-hidden="true">{{ $group }}</p>
                    @endif
                    @foreach ($options as $option)
                        <button type="button" role="option" wire:key="interest-{{ $option['value'] }}"
                                x-show="matches(@js($option['label'].' '.$option['note']))"
                                @click="pick(@js($option['value']))" :aria-selected="(value === @js($option['value'])).toString()"
                                class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left transition hover:bg-navy-50 focus:bg-navy-50 aria-selected:bg-brand-50">
                            @if ($option['image'])
                                <img src="{{ $option['image'] }}" alt="" width="56" height="40" loading="lazy" decoding="async" class="h-10 w-14 shrink-0 rounded-lg object-cover">
                            @else
                                <span class="flex h-10 w-14 shrink-0 items-center justify-center rounded-lg bg-navy-50 text-brand-600"><x-dynamic-component :component="$option['icon']" class="size-5" /></span>
                            @endif
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm leading-snug font-bold text-navy-900">{{ $option['label'] }}</span>
                                @if ($option['note'])
                                    <span class="block text-xs text-ink-500">{{ $option['note'] }}</span>
                                @endif
                            </span>
                            <x-heroicon-m-check class="size-5 shrink-0 text-brand-600" x-show="value === {{ \Illuminate\Support\Js::from($option['value']) }}" x-cloak />
                        </button>
                    @endforeach
                </div>
            @endforeach
            <p class="px-3 py-6 text-center text-sm text-ink-500" x-show="query && ! Object.values(labels).some((t) => matches(t))" x-cloak>Nothing matches. Choose “General inquiry” and tell us in your message.</p>
        </div>
    </div>
</div>

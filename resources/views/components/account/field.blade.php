@props(['name', 'label', 'type' => 'text', 'value' => null, 'bag' => 'default', 'icon' => null, 'hint' => null])
@php
    $error = $errors->getBag($bag)->first($name);
    $id = $bag.'-'.$name;
    $secret = $type === 'password';
@endphp
<div @if ($secret) x-data="{ show: false }" @endif {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="label">{{ $label }}</label>
    <div class="relative">
        @if ($icon)
            <x-dynamic-component :component="$icon" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-ink-400" />
        @endif
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($secret) :type="show ? 'text' : 'password'" @else value="{{ old($name, $value) }}" @endif
               @if ($error) aria-invalid="true" @endif
               {{ $attributes->except('class')->class(['input', 'pl-12' => $icon, 'pr-12' => $secret, 'input-error' => $error]) }}>
        @if ($secret)
            <button type="button" @click="show = ! show" :aria-label="show ? 'Hide password' : 'Show password'" aria-label="Show password"
                    class="absolute top-1/2 right-1.5 flex size-10 -translate-y-1/2 items-center justify-center rounded-full text-ink-400 hover:text-navy-900">
                <x-heroicon-o-eye x-show="! show" class="size-5" />
                <x-heroicon-o-eye-slash x-show="show" x-cloak class="size-5" />
            </button>
        @endif
    </div>
    @if ($error)
        <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $error }}</p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-ink-500">{{ $hint }}</p>
    @endif
</div>

<div class="card p-6 sm:p-8">
    @if ($sent)
        <div class="flex flex-col items-center py-10 text-center" x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'center' })">
            <div class="flex size-16 items-center justify-center rounded-full bg-emerald-50 ring-8 ring-emerald-50/50">
                <x-heroicon-o-check class="size-8 text-emerald-600" />
            </div>
            <h3 class="mt-6 text-2xl font-extrabold text-ink-950">Message sent — thank you!</h3>
            <p class="mt-2 max-w-sm text-ink-600">We'll get back to you as soon as possible, usually the same business day.</p>
            <button type="button" wire:click="sendAnother" class="btn btn-light mt-8">Send another message</button>
        </div>
    @else
        <h2 class="text-2xl font-extrabold text-ink-950">Send us a message</h2>
        <p class="mt-1 text-sm text-ink-500">Fields marked * are required. We never share your details.</p>

        <form wire:submit="submit" class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2" novalidate>
            <div>
                <label for="c-name" class="label">Full name *</label>
                <input id="c-name" type="text" wire:model.blur="name" autocomplete="name" @class(['input', 'input-error' => $errors->has('name')])>
                @error('name') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="c-phone" class="label">Phone number *</label>
                <input id="c-phone" type="tel" inputmode="tel" wire:model.blur="phone" autocomplete="tel" placeholder="09XX XXX XXX" @class(['input', 'input-error' => $errors->has('phone')])>
                @error('phone') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="c-email" class="label">Email address</label>
                <input id="c-email" type="email" inputmode="email" wire:model.blur="email" autocomplete="email" @class(['input', 'input-error' => $errors->has('email')])>
                @error('email') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="c-interest" class="label">Service or vehicle of interest *</label>
                <select id="c-interest" wire:model="interest" @class(['input', 'input-error' => $errors->has('interest')])>
                    <option value="general">General inquiry</option>
                    <optgroup label="Services">
                        @foreach ($this->services as $s)
                            <option value="service:{{ $s->id }}">{{ $s->title }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Vehicles">
                        @foreach ($this->vehicles as $v)
                            <option value="vehicle:{{ $v->id }}">{{ $v->make }} {{ $v->model }} {{ $v->year }}</option>
                        @endforeach
                    </optgroup>
                </select>
                @error('interest') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label for="c-body" class="label">Message *</label>
                <textarea id="c-body" rows="5" wire:model.blur="body" placeholder="How can we help?" @class(['input resize-y', 'input-error' => $errors->has('body')])></textarea>
                @error('body') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>

            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="c-website">Website</label>
                <input id="c-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            @error('form')
                <p class="rounded-xl bg-red-50 p-3 text-sm font-medium text-red-700 sm:col-span-2">{{ $message }}</p>
            @enderror

            <div class="sm:col-span-2">
                <button type="submit" class="btn btn-primary btn-lg w-full sm:w-auto" wire:loading.attr="disabled" wire:target="submit">
                    <svg wire:loading wire:target="submit" class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    <span wire:loading.remove wire:target="submit">Send message</span>
                    <span wire:loading wire:target="submit">Sending…</span>
                    <x-heroicon-m-paper-airplane class="size-5" wire:loading.remove wire:target="submit" />
                </button>
            </div>
        </form>
    @endif
</div>

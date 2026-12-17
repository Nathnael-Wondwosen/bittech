<div class="card p-6 sm:p-8">
    @if ($sent)
        <div class="flex flex-col items-center py-10 text-center" x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'center' })">
            <div class="flex size-16 items-center justify-center rounded-full bg-emerald-50 ring-8 ring-emerald-50/50">
                <x-heroicon-o-check class="size-8 text-emerald-600" />
            </div>
            <h3 class="mt-6 text-2xl font-extrabold text-ink-950">Thank you, we've received your request</h3>
            <p class="mt-2 max-w-sm text-ink-600">Our team will review your needs and contact you with a tailored offer, usually within one business day.</p>
            <button type="button" wire:click="sendAnother" class="btn btn-light mt-8">Send another request</button>
        </div>
    @else
        <h2 class="text-2xl font-extrabold text-ink-950">Request a corporate offer</h2>
        <p class="mt-1 text-sm text-ink-500">Tell us what you need and we'll prepare a tailored quote. Fields marked * are required.</p>

        <form wire:submit="submit" class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2" novalidate>
            <div class="sm:col-span-2">
                <label for="k-company" class="label">Company or organisation *</label>
                <input id="k-company" type="text" wire:model.blur="company" autocomplete="organization" @class(['input', 'input-error' => $errors->has('company')])>
                @error('company') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="k-name" class="label">Contact person *</label>
                <input id="k-name" type="text" wire:model.blur="name" autocomplete="name" @class(['input', 'input-error' => $errors->has('name')])>
                @error('name') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="k-phone" class="label">Phone number *</label>
                <input id="k-phone" type="tel" inputmode="tel" wire:model.blur="phone" autocomplete="tel" placeholder="09XX XXX XXX" @class(['input', 'input-error' => $errors->has('phone')])>
                @error('phone') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label for="k-email" class="label">Work e-mail *</label>
                <input id="k-email" type="email" inputmode="email" wire:model.blur="email" autocomplete="email" @class(['input', 'input-error' => $errors->has('email')])>
                @error('email') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="k-vehicles" class="label">Number of vehicles *</label>
                <input id="k-vehicles" type="number" min="1" max="200" inputmode="numeric" wire:model.blur="vehicles" @class(['input', 'input-error' => $errors->has('vehicles')])>
                @error('vehicles') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="k-duration" class="label">Rental period *</label>
                <select id="k-duration" wire:model="duration" @class(['input', 'input-error' => $errors->has('duration')])>
                    @foreach (\App\Livewire\CorporateEnquiryForm::DURATIONS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('duration') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>

            <fieldset class="sm:col-span-2">
                <legend class="label">Vehicle types</legend>
                <div class="mt-1 flex flex-wrap gap-2">
                    @foreach (\App\Livewire\CorporateEnquiryForm::VEHICLE_TYPES as $type)
                        <label class="cursor-pointer">
                            <input type="checkbox" value="{{ $type }}" wire:model="types" class="peer sr-only">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-sm font-semibold text-navy-800 ring-1 ring-navy-100 transition peer-checked:bg-navy-800 peer-checked:text-white peer-checked:ring-navy-800 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 hover:ring-navy-300">
                                {{ $type }}
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('types') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </fieldset>

            <fieldset>
                <legend class="label">Drivers needed? *</legend>
                <div class="mt-1 grid grid-cols-3 gap-1 rounded-xl bg-navy-50 p-1 ring-1 ring-navy-100">
                    @foreach (['yes' => 'With driver', 'no' => 'Self-drive', 'either' => 'Not sure'] as $value => $label)
                        <label class="cursor-pointer">
                            <input type="radio" value="{{ $value }}" wire:model="driver" class="peer sr-only">
                            <span class="block rounded-lg px-2 py-2 text-center text-xs font-bold text-navy-700 transition peer-checked:bg-white peer-checked:text-brand-600 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 sm:text-sm">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div>
                <label for="k-start" class="label">Preferred start date</label>
                <input id="k-start" type="date" min="{{ today()->toDateString() }}" wire:model.blur="start" @class(['input', 'input-error' => $errors->has('start')])>
                @error('start') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="k-details" class="label">Anything else we should know?</label>
                <textarea id="k-details" rows="4" wire:model.blur="details" placeholder="E.g. field trips outside Addis, airport pickups for visiting staff, invoicing requirements…" @class(['input resize-y', 'input-error' => $errors->has('details')])></textarea>
                @error('details') <p class="field-error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
            </div>

            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="k-website">Website</label>
                <input id="k-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            @error('form')
                <p class="rounded-xl bg-red-50 p-3 text-sm font-medium text-red-700 sm:col-span-2">{{ $message }}</p>
            @enderror

            <div class="sm:col-span-2">
                <button type="submit" class="btn btn-primary btn-lg w-full sm:w-auto" wire:loading.attr="disabled" wire:target="submit">
                    <svg wire:loading wire:target="submit" class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    <span wire:loading.remove wire:target="submit">Request an offer</span>
                    <span wire:loading wire:target="submit">Sending…</span>
                    <x-heroicon-m-paper-airplane class="size-5" wire:loading.remove wire:target="submit" />
                </button>
            </div>
        </form>
    @endif
</div>

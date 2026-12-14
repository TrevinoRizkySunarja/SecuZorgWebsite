<div class="mt-5 space-y-4">
    <div>
        <label for="name" class="field-label">Naam *</label>
        <input id="name" name="name" value="{{ old('name', $location->name) }}" required maxlength="120" class="field-input" placeholder="Afdeling Spoedeisende Hulp">
        <x-input-error :messages="$errors->get('name')" />
    </div>
    <div>
        <label for="client" class="field-label">Opdrachtgever</label>
        <input id="client" name="client" value="{{ old('client', $location->client) }}" maxlength="120" class="field-input" placeholder="Naam zorginstelling">
        <x-input-error :messages="$errors->get('client')" />
    </div>
    <div class="grid gap-4 sm:grid-cols-[1.4fr_1fr]">
        <div>
            <label for="address" class="field-label">Adres</label>
            <input id="address" name="address" value="{{ old('address', $location->address) }}" maxlength="160" class="field-input">
            <x-input-error :messages="$errors->get('address')" />
        </div>
        <div>
            <label for="city" class="field-label">Plaats</label>
            <input id="city" name="city" value="{{ old('city', $location->city) }}" maxlength="80" class="field-input">
            <x-input-error :messages="$errors->get('city')" />
        </div>
    </div>
    <fieldset>
        <legend class="field-label">Kleur in het rooster</legend>
        <div class="flex flex-wrap gap-2">
            @foreach ($colors as $key => $label)
                <label class="cursor-pointer">
                    <input type="radio" name="color" value="{{ $key }}" class="peer sr-only" @checked(old('color', $location->color) === $key)>
                    <span class="flex items-center gap-2 rounded-lg border border-ink-200 px-3 py-1.5 text-sm font-semibold text-ink-700 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-focus-visible:ring-2 peer-focus-visible:ring-sky-400">
                        <span class="h-3 w-3 rounded-full dot-{{ $key }}"></span>{{ $label }}
                    </span>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('color')" />
    </fieldset>
</div>

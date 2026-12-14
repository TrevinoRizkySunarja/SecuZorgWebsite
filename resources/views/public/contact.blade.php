<x-layouts.public title="Contact" description="Neem contact op met SecuZorg Group voor een adviesgesprek over beveiliging in uw zorginstelling.">
    @include('public.partials.page-hero', [
        'eyebrow' => 'Contact',
        'heading' => 'Laten we het over veiligheid hebben',
        'intro' => 'Stel uw vraag via het formulier of bel ons direct. We nemen zo snel mogelijk contact met u op.',
    ])

    <section class="py-16 lg:py-24">
        <div class="container-site grid gap-10 lg:grid-cols-[1fr_22rem] lg:gap-16">
            <div class="card p-6 sm:p-10">
                @if (session('status') === 'contact-sent')
                    <div role="status" class="flex flex-col items-start gap-4">
                        <span class="grid h-14 w-14 place-items-center rounded-2xl bg-care-50 text-care-600"><x-icon name="check" :size="28" /></span>
                        <h2 class="text-2xl font-semibold">Bedankt voor uw bericht</h2>
                        <p>We hebben uw bericht goed ontvangen en nemen zo snel mogelijk contact met u op. Is het dringend? Bel ons dan op <a href="tel:+31103133986" class="num font-semibold text-brand-600">010 313 3986</a>.</p>
                        <a href="{{ route('home') }}" class="btn-secondary mt-2">Terug naar home</a>
                    </div>
                @else
                    <h2 class="text-2xl font-semibold">Stuur ons een bericht</h2>
                    <p class="mt-1 text-ink-500">Velden met * zijn verplicht.</p>

                    <form method="POST" action="{{ route('contact.store') }}" class="mt-8 grid gap-5 sm:grid-cols-2">
                        @csrf

                        {{-- Honeypot: onzichtbaar voor mensen, bots vullen het in. --}}
                        <div class="absolute -left-[9999px]" aria-hidden="true">
                            <label for="website">Laat dit veld leeg</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div>
                            <label for="name" class="field-label">Naam *</label>
                            <input id="name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" class="field-input">
                            <x-input-error :messages="$errors->get('name')" />
                        </div>
                        <div>
                            <label for="organisation" class="field-label">Organisatie</label>
                            <input id="organisation" name="organisation" value="{{ old('organisation') }}" maxlength="160" autocomplete="organization" class="field-input">
                            <x-input-error :messages="$errors->get('organisation')" />
                        </div>
                        <div>
                            <label for="email" class="field-label">E-mailadres *</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="160" autocomplete="email" class="field-input">
                            <x-input-error :messages="$errors->get('email')" />
                        </div>
                        <div>
                            <label for="phone" class="field-label">Telefoonnummer</label>
                            <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel" class="field-input">
                            <x-input-error :messages="$errors->get('phone')" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="subject" class="field-label">Onderwerp *</label>
                            <select id="subject" name="subject" class="field-input">
                                @foreach ($subjects as $key => $label)
                                    <option value="{{ $key }}" @selected(old('subject', $preset) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('subject')" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="message" class="field-label">Bericht *</label>
                            <textarea id="message" name="message" rows="6" required minlength="10" maxlength="3000" class="field-input">{{ old('message') }}</textarea>
                            <x-input-error :messages="$errors->get('message')" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="flex items-start gap-3 text-[0.9375rem]">
                                <input type="checkbox" name="privacy" value="1" @checked(old('privacy')) required class="mt-1 h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                                <span>Ik geef toestemming dat SecuZorg Group mijn gegevens gebruikt om mijn vraag te beantwoorden. Zie de <a href="{{ route('privacy') }}" class="font-semibold text-brand-600 underline underline-offset-2">privacyverklaring</a>. *</span>
                            </label>
                            <x-input-error :messages="$errors->get('privacy')" />
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="btn-primary">Verstuur bericht <x-icon name="send" :size="18" /></button>
                        </div>
                    </form>
                @endif
            </div>

            <aside class="space-y-5">
                <div class="rounded-3xl bg-ink-950 p-7 text-white">
                    <h2 class="text-lg font-semibold !text-white">Direct contact</h2>
                    <a href="tel:+31103133986" class="mt-4 flex items-center gap-3 rounded-2xl bg-white/5 p-4 hover:bg-white/10">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-600"><x-icon name="phone" /></span>
                        <span>
                            <span class="block text-sm text-ink-300">Bel ons, 24/7</span>
                            <span class="num block font-display text-lg font-semibold">010 313 3986</span>
                        </span>
                    </a>
                </div>
                <div class="card p-7">
                    <h2 class="text-lg font-semibold">Werkt u bij SecuZorg?</h2>
                    <p class="mt-2 text-[0.9375rem]">Bekijk uw rooster en loonstroken in het medewerkersportaal.</p>
                    <a href="{{ route('login') }}" class="btn-secondary mt-4 w-full"><x-icon name="lock" :size="16" /> Naar het portaal</a>
                </div>
            </aside>
        </div>
    </section>
</x-layouts.public>

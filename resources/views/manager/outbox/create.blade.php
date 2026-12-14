@php($audience = old('audience', $preselected ? 'selected' : 'all'))
@php($selected = collect(old('recipients', $preselected))->map(fn ($id) => (int) $id)->all())
<x-layouts.app title="Nieuw bericht">
    <a href="{{ route('inbox.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Inbox</a>
    <x-page-header title="Nieuw bericht" subtitle="Het bericht komt in de portaal-inbox van de ontvangers." />

    <form method="POST" action="{{ route('manager.outbox.store') }}" class="grid max-w-5xl gap-6 lg:grid-cols-[1.3fr_1fr]">
        @csrf
        <div class="card space-y-5 p-6 sm:p-8">
            <div>
                <label for="subject" class="field-label">Onderwerp *</label>
                <input id="subject" name="subject" value="{{ old('subject') }}" required maxlength="150" class="field-input" placeholder="Bijv. Nieuwe huisregels SEH vanaf maandag">
                <x-input-error :messages="$errors->get('subject')" />
            </div>
            <div>
                <label for="body" class="field-label">Bericht *</label>
                <textarea id="body" name="body" rows="10" required maxlength="5000" class="field-input">{{ old('body') }}</textarea>
                <p class="field-hint">Platte tekst, max. 5000 tekens. Wordt versleuteld opgeslagen.</p>
                <x-input-error :messages="$errors->get('body')" />
            </div>
            <label class="flex items-start gap-3">
                <input type="hidden" name="important" value="0">
                <input type="checkbox" name="important" value="1" @checked(old('important')) class="mt-1 h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                <span><span class="block font-semibold text-ink-900">Markeer als belangrijk</span><span class="text-sm text-ink-500">Valt op in de inbox en in de e-mailmelding.</span></span>
            </label>
            <label class="flex items-start gap-3">
                <input type="hidden" name="notify" value="0">
                <input type="checkbox" name="notify" value="1" @checked(old('notify', true)) class="mt-1 h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                <span><span class="block font-semibold text-ink-900">Ook e-mailmelding sturen</span><span class="text-sm text-ink-500">Zonder de inhoud; die staat alleen in het portaal.</span></span>
            </label>
            <button type="submit" class="btn-primary"><x-icon name="send" :size="18" /> Versturen</button>
        </div>

        <fieldset class="card h-fit p-6">
            <legend class="sr-only">Ontvangers</legend>
            <h2 class="text-lg font-semibold">Aan</h2>
            <x-input-error :messages="$errors->get('audience')" />
            <div class="mt-4 space-y-2">
                <label class="flex items-start gap-3 rounded-xl border border-ink-200 p-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                    <input type="radio" name="audience" value="all" @checked($audience === 'all') class="mt-1 text-brand-600 focus:ring-brand-500">
                    <span><span class="block font-semibold text-ink-900">Alle actieve medewerkers</span></span>
                </label>
                <div class="flex items-start gap-3 rounded-xl border border-ink-200 p-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                    <input id="aud-location" type="radio" name="audience" value="location" @checked($audience === 'location') class="mt-1 text-brand-600 focus:ring-brand-500">
                    <div class="flex-1">
                        <label for="aud-location" class="block cursor-pointer font-semibold text-ink-900">Ingeroosterd op locatie</label>
                        <span class="block text-sm text-ink-500">Iedereen met een dienst daar deze of volgende week.</span>
                        <label for="location_id" class="sr-only">Locatie</label>
                        <select id="location_id" name="location_id" class="field-input mt-2 !py-2">
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}" @selected((int) old('location_id') === $location->id)>{{ $location->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('location_id')" />
                    </div>
                </div>
                <label class="flex items-start gap-3 rounded-xl border border-ink-200 p-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                    <input type="radio" name="audience" value="selected" @checked($audience === 'selected') class="mt-1 text-brand-600 focus:ring-brand-500">
                    <span class="block font-semibold text-ink-900">Specifieke personen</span>
                </label>
            </div>

            <div class="mt-4">
                <label for="recipient-filter" class="sr-only">Zoek ontvanger</label>
                <input id="recipient-filter" type="search" data-filter-list="recipient-list" placeholder="Zoek op naam…" class="field-input !py-2">
                <ul id="recipient-list" class="mt-2 max-h-72 space-y-0.5 overflow-y-auto rounded-xl border border-ink-100 p-1.5">
                    @foreach ($users as $user)
                        <li>
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg px-2 py-1.5 hover:bg-ink-50">
                                <input type="checkbox" name="recipients[]" value="{{ $user->id }}" @checked(in_array($user->id, $selected, true)) class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                                <span class="min-w-0 flex-1 truncate text-[0.9375rem] text-ink-900">{{ $user->name }}</span>
                                @unless ($user->isEmployee())<span class="badge bg-brand-50 text-brand-700">{{ $user->role->label() }}</span>@endunless
                            </label>
                        </li>
                    @endforeach
                </ul>
                <p class="field-hint">Aanvinken selecteert automatisch "Specifieke personen".</p>
                <x-input-error :messages="$errors->get('recipients')" />
            </div>
        </fieldset>
    </form>
</x-layouts.app>

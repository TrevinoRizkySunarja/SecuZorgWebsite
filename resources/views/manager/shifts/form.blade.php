@php($editing = $shift->exists)
<x-layouts.app :title="$editing ? 'Dienst bewerken' : 'Nieuwe dienst'">
    <a href="{{ route('manager.schedule.index', ['week' => \App\Support\Week::containing($shift->starts_at)->key()]) }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Rooster</a>
    <x-page-header :title="$editing ? 'Dienst bewerken' : 'Nieuwe dienst'" subtitle="Tijden per halfuur. Eindtijd vóór de begintijd? Dan wordt het automatisch een nachtdienst tot de volgende dag.">
        @if ($editing)
            <x-slot:actions>
                <span class="badge {{ $shift->isPublished() ? 'bg-brand-50 text-brand-700' : 'bg-amber-50 text-amber-800' }}">{{ $shift->isPublished() ? 'Gepubliceerd' : 'Concept' }}</span>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="grid max-w-5xl gap-6 lg:grid-cols-[1fr_18rem]">
        <form method="POST" action="{{ $editing ? route('manager.shifts.update', $shift) : route('manager.shifts.store') }}" class="card p-6 sm:p-8">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="user_id" class="field-label">Medewerker</label>
                    <select id="user_id" name="user_id" class="field-input">
                        <option value="">— Open dienst (nog niemand) —</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected((int) old('user_id', $shift->user_id) === $employee->id)>{{ $employee->name }}{{ $employee->employee_number ? ' ('.$employee->employee_number.')' : '' }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('user_id')" />
                </div>

                <div class="sm:col-span-2">
                    <label for="location_id" class="field-label">Locatie *</label>
                    <select id="location_id" name="location_id" required class="field-input">
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((int) old('location_id', $shift->location_id) === $location->id)>{{ $location->name }}{{ $location->client ? ' · '.$location->client : '' }}</option>
                        @endforeach
                    </select>
                    @if ($locations->isEmpty())
                        <p class="field-error">Maak eerst een <a href="{{ route('manager.locations.index') }}" class="underline">locatie</a> aan.</p>
                    @endif
                    <x-input-error :messages="$errors->get('location_id')" />
                </div>

                <div class="sm:col-span-2">
                    <label for="date" class="field-label">Datum *</label>
                    <input id="date" type="date" name="date" value="{{ old('date', $shift->starts_at->format('Y-m-d')) }}" required class="field-input num">
                    <x-input-error :messages="$errors->get('date')" />
                </div>

                <div>
                    <label for="start_time" class="field-label">Begintijd *</label>
                    <input id="start_time" type="time" step="1800" name="start_time" value="{{ old('start_time', $shift->starts_at->format('H:i')) }}" required class="field-input num">
                    <x-input-error :messages="$errors->get('start_time')" />
                </div>
                <div>
                    <label for="end_time" class="field-label">Eindtijd *</label>
                    <input id="end_time" type="time" step="1800" name="end_time" value="{{ old('end_time', $shift->ends_at->format('H:i')) }}" required class="field-input num">
                    <x-input-error :messages="$errors->get('end_time')" />
                </div>

                <div>
                    <label for="break_minutes" class="field-label">Pauze (minuten) *</label>
                    <input id="break_minutes" type="number" min="0" max="180" step="5" name="break_minutes" value="{{ old('break_minutes', $shift->break_minutes) }}" required class="field-input num">
                    <x-input-error :messages="$errors->get('break_minutes')" />
                </div>
                <div>
                    <label for="post" class="field-label">Post / taak</label>
                    <input id="post" name="post" value="{{ old('post', $shift->post) }}" maxlength="80" list="posts" class="field-input" placeholder="Receptie">
                    <datalist id="posts">@foreach ($posts as $post)<option value="{{ $post }}">@endforeach</datalist>
                    <x-input-error :messages="$errors->get('post')" />
                </div>

                <div class="sm:col-span-2">
                    <label for="notes" class="field-label">Notitie voor medewerker</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="500" class="field-input" placeholder="Bijv. melden bij de teamleider van afdeling B.">{{ old('notes', $shift->notes) }}</textarea>
                    <x-input-error :messages="$errors->get('notes')" />
                </div>

                @unless ($shift->isPublished())
                    <label class="flex items-start gap-3 rounded-xl bg-brand-50 p-4 sm:col-span-2">
                        <input type="hidden" name="publish" value="0">
                        <input type="checkbox" name="publish" value="1" @checked(old('publish')) class="mt-1 h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                        <span><span class="block font-semibold text-ink-900">Direct publiceren</span><span class="text-sm text-ink-600">Anders blijft de dienst een concept tot je de week publiceert.</span></span>
                    </label>
                @endunless
            </div>

            <div class="mt-8 flex gap-3 border-t border-ink-100 pt-6">
                <button type="submit" class="btn-primary">{{ $editing ? 'Opslaan' : 'Dienst toevoegen' }}</button>
                <a href="{{ route('manager.schedule.index', ['week' => \App\Support\Week::containing($shift->starts_at)->key()]) }}" class="btn-ghost">Annuleren</a>
            </div>
        </form>

        <aside class="space-y-4">
            <div class="card p-5 text-[0.9375rem]">
                <h2 class="font-semibold">Automatische controles</h2>
                <ul class="mt-3 space-y-2 text-ink-600">
                    <li class="flex gap-2"><x-icon name="check" :size="18" class="text-care-600" /> Geen dubbele boekingen</li>
                    <li class="flex gap-2"><x-icon name="check" :size="18" class="text-care-600" /> Maximaal 16 uur per dienst</li>
                    <li class="flex gap-2"><x-icon name="check" :size="18" class="text-care-600" /> Nachtdiensten over middernacht</li>
                </ul>
            </div>
            @if ($editing)
                <form method="POST" action="{{ route('manager.shifts.destroy', $shift) }}" data-confirm="Deze dienst verwijderen?{{ $shift->isPublished() && $shift->user ? ' '.$shift->user->firstName().' ziet hem dan niet meer in het rooster.' : '' }}" class="card p-5">
                    @csrf @method('DELETE')
                    <button class="btn-danger btn-sm w-full"><x-icon name="trash" :size="16" /> Dienst verwijderen</button>
                </form>
            @endif
        </aside>
    </div>
</x-layouts.app>

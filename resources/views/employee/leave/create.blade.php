@php($h = fn ($v) => \App\Models\LeaveRequest::formatHours($v))
<x-layouts.app title="Verlof aanvragen">
    <a href="{{ route('employee.leave.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Verlof</a>
    <x-page-header title="Verlof aanvragen" subtitle="Je leidinggevende krijgt direct een melding en beoordeelt je aanvraag." />

    <div class="grid max-w-5xl gap-6 lg:grid-cols-[1fr_18rem]">
        <form method="POST" action="{{ route('employee.leave.store') }}" class="card p-6 sm:p-8">
            @csrf

            <div class="space-y-6">
                <div>
                    <label for="type" class="field-label">Soort verlof *</label>
                    <select id="type" name="type" class="field-input" data-hint-target="type-hint">
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" data-hint="{{ $type->hint() }}" @selected(old('type', $preset) === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    <p id="type-hint" class="field-hint" aria-live="polite">{{ (\App\Enums\LeaveType::tryFrom((string) old('type', $preset)) ?? \App\Enums\LeaveType::Vacation)->hint() }}</p>
                    <x-input-error :messages="$errors->get('type')" />
                </div>

                <label class="flex items-center gap-3 rounded-xl bg-ink-50 px-4 py-3">
                    <input type="hidden" name="all_day" value="0">
                    <input type="checkbox" name="all_day" value="1" data-hides="time-fields" data-shows="end-date-field" @checked(filter_var(old('all_day', true), FILTER_VALIDATE_BOOLEAN))
                           class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                    <span><span class="font-semibold text-ink-900">Hele dag(en)</span> <span class="text-sm text-ink-500">Uitvinken voor een deel van de dag, bijv. een doktersafspraak.</span></span>
                </label>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="start_date" class="field-label">Van *</label>
                        <input id="start_date" type="date" name="start_date" value="{{ old('start_date', now()->addWeek()->format('Y-m-d')) }}" min="{{ now()->subDays(30)->format('Y-m-d') }}" required class="field-input num">
                        <x-input-error :messages="$errors->get('start_date')" />
                    </div>
                    <div id="end-date-field">
                        <label for="end_date" class="field-label">Tot en met *</label>
                        <input id="end_date" type="date" name="end_date" value="{{ old('end_date', now()->addWeek()->format('Y-m-d')) }}" min="{{ now()->subDays(30)->format('Y-m-d') }}" required class="field-input num">
                        <x-input-error :messages="$errors->get('end_date')" />
                    </div>
                </div>

                <fieldset id="time-fields" class="grid gap-5 sm:grid-cols-2" hidden>
                    <legend class="sr-only">Tijden</legend>
                    <div>
                        <label for="start_time" class="field-label">Begintijd *</label>
                        <input id="start_time" type="time" name="start_time" value="{{ old('start_time', '09:00') }}" class="field-input num">
                        <x-input-error :messages="$errors->get('start_time')" />
                    </div>
                    <div>
                        <label for="end_time" class="field-label">Eindtijd *</label>
                        <input id="end_time" type="time" name="end_time" value="{{ old('end_time', '12:00') }}" class="field-input num">
                        <x-input-error :messages="$errors->get('end_time')" />
                    </div>
                </fieldset>

                <div>
                    <label for="reason" class="field-label">Reden / toelichting</label>
                    <textarea id="reason" name="reason" rows="3" maxlength="1000" class="field-input" placeholder="Bijv. vakantie naar familie, huwelijk van mijn zus, tandartsafspraak">{{ old('reason') }}</textarea>
                    <p class="field-hint">Verplicht bij bijzonder en onbetaald verlof. Alleen jij en leidinggevenden kunnen dit lezen; het wordt versleuteld opgeslagen.</p>
                    <x-input-error :messages="$errors->get('reason')" />
                </div>
            </div>

            <div class="mt-8 flex gap-3 border-t border-ink-100 pt-6">
                <button type="submit" class="btn-primary"><x-icon name="send" :size="18" /> Aanvraag versturen</button>
                <a href="{{ route('employee.leave.index') }}" class="btn-ghost">Annuleren</a>
            </div>
        </form>

        <aside class="space-y-4">
            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-500">Vakantiesaldo {{ $balance->year }}</h2>
                <p class="num mt-1 font-display text-3xl font-semibold text-ink-900">{{ $h($balance->remaining()) }} uur</p>
                @if ($balance->pending > 0)
                    <p class="num text-sm text-amber-800">{{ $h($balance->pending) }} uur nog in behandeling</p>
                @endif
            </div>
            <div class="card p-5 text-[0.9375rem]">
                <h2 class="font-semibold">Zo worden uren berekend</h2>
                <ul class="mt-3 space-y-2 text-ink-600">
                    <li class="flex gap-2"><x-icon name="check" :size="18" class="text-care-600" /> Ben je al ingeroosterd? Dan tellen de uren van die diensten.</li>
                    <li class="flex gap-2"><x-icon name="check" :size="18" class="text-care-600" /> Anders {{ $h($dailyHours) }} uur per werkdag (contracturen ÷ 5).</li>
                    <li class="flex gap-2"><x-icon name="check" :size="18" class="text-care-600" /> Deel van een dag: de werkelijke uren.</li>
                </ul>
            </div>
        </aside>
    </div>
</x-layouts.app>

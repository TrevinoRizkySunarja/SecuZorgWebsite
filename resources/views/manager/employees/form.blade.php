@php($editing = $employee->exists)
<x-layouts.app :title="$editing ? 'Medewerker bewerken' : 'Nieuwe medewerker'">
    <a href="{{ $editing ? route('manager.employees.show', $employee) : route('manager.employees.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Terug</a>
    <x-page-header :title="$editing ? $employee->name.' bewerken' : 'Nieuwe medewerker'" :subtitle="$editing ? null : 'Meerdere tegelijk? Gebruik importeren vanuit Excel/CSV.'" />

    <form method="POST" action="{{ $editing ? route('manager.employees.update', $employee) : route('manager.employees.store') }}" class="card max-w-3xl p-6 sm:p-8">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="field-label">Volledige naam *</label>
                <input id="name" name="name" value="{{ old('name', $employee->name) }}" required maxlength="120" class="field-input" autocomplete="off">
                <x-input-error :messages="$errors->get('name')" />
            </div>
            <div class="sm:col-span-2">
                <label for="email" class="field-label">E-mailadres *</label>
                <input id="email" type="email" name="email" value="{{ old('email', $employee->email) }}" required maxlength="160" class="field-input" autocomplete="off">
                <p class="field-hint">Hiermee logt de medewerker in.</p>
                <x-input-error :messages="$errors->get('email')" />
            </div>
            <div>
                <label for="employee_number" class="field-label">Personeelsnummer</label>
                <input id="employee_number" name="employee_number" value="{{ old('employee_number', $employee->employee_number) }}" maxlength="30" class="field-input" placeholder="SZ-1001">
                <x-input-error :messages="$errors->get('employee_number')" />
            </div>
            <div>
                <label for="job_title" class="field-label">Functie</label>
                <input id="job_title" name="job_title" value="{{ old('job_title', $employee->job_title) }}" maxlength="100" class="field-input" placeholder="Zorgbeveiliger" list="functies">
                <datalist id="functies">
                    <option value="Zorgbeveiliger"><option value="Senior zorgbeveiliger"><option value="Teamleider beveiliging"><option value="Receptiebeveiliger"><option value="Mobiele surveillant">
                </datalist>
                <x-input-error :messages="$errors->get('job_title')" />
            </div>
            <div>
                <label for="phone" class="field-label">Telefoon</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone', $employee->phone) }}" maxlength="40" class="field-input">
                <x-input-error :messages="$errors->get('phone')" />
            </div>
            <div>
                <label for="contract_hours" class="field-label">Contracturen per week</label>
                <input id="contract_hours" type="number" min="0" max="60" name="contract_hours" value="{{ old('contract_hours', $employee->contract_hours) }}" class="field-input num">
                <x-input-error :messages="$errors->get('contract_hours')" />
            </div>

            <div class="sm:col-span-2">
                <label for="leave_hours_per_year" class="field-label">Verlofuren per jaar</label>
                <input id="leave_hours_per_year" type="number" step="0.5" min="0" max="1000" name="leave_hours_per_year" value="{{ old('leave_hours_per_year', $employee->leave_hours_per_year !== null ? (float) $employee->leave_hours_per_year : null) }}" class="field-input num sm:max-w-xs" placeholder="Automatisch">
                <p class="field-hint">Leeg laten = wettelijk minimum: 4 × contracturen per week. Vul in als de cao of het contract meer geeft.</p>
                <x-input-error :messages="$errors->get('leave_hours_per_year')" />
            </div>

            @unless ($editing)
                <label class="flex items-start gap-3 rounded-xl bg-brand-50 p-4 sm:col-span-2">
                    <input type="checkbox" name="send_invite" value="1" checked class="mt-1 h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                    <span><span class="block font-semibold text-ink-900">Stuur direct een uitnodiging</span><span class="text-sm text-ink-600">De medewerker ontvangt een e-mail om zelf een wachtwoord in te stellen.</span></span>
                </label>
            @endunless
        </div>

        <div class="mt-8 flex gap-3 border-t border-ink-100 pt-6">
            <button type="submit" class="btn-primary">{{ $editing ? 'Opslaan' : 'Medewerker aanmaken' }}</button>
            <a href="{{ $editing ? route('manager.employees.show', $employee) : route('manager.employees.index') }}" class="btn-ghost">Annuleren</a>
        </div>
    </form>
</x-layouts.app>

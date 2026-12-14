@php($editing = $account->exists)
@php($isSelf = $editing && $account->is(auth()->user()))
<x-layouts.app :title="$editing ? 'Account bewerken' : 'Nieuw account'">
    <a href="{{ route('admin.accounts.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Accounts</a>
    <x-page-header eyebrow="Beheer" :title="$editing ? $account->name : 'Nieuw account'" />

    <div class="grid max-w-5xl gap-6 lg:grid-cols-[1fr_20rem]">
        <form method="POST" action="{{ $editing ? route('admin.accounts.update', $account) : route('admin.accounts.store') }}" class="card p-6 sm:p-8">
            @csrf
            @if ($editing) @method('PUT') @endif

            <fieldset>
                <legend class="field-label">Rol *</legend>
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach ($roles as $r)
                        <label class="cursor-pointer">
                            <input type="radio" name="role" value="{{ $r->value }}" class="peer sr-only" @checked(old('role', $account->role?->value ?? 'employee') === $r->value) @disabled($isSelf && $account->role !== $r)>
                            <span class="block h-full rounded-xl border border-ink-200 p-3 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-focus-visible:ring-2 peer-focus-visible:ring-sky-400 peer-disabled:cursor-not-allowed peer-disabled:opacity-50">
                                <span class="block font-semibold text-ink-900">{{ $r->label() }}</span>
                                <span class="mt-0.5 block text-xs text-ink-500">{{ $r->description() }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @if ($isSelf)<input type="hidden" name="role" value="{{ $account->role->value }}">@endif
                <x-input-error :messages="$errors->get('role')" />
            </fieldset>

            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="field-label">Volledige naam *</label>
                    <input id="name" name="name" value="{{ old('name', $account->name) }}" required maxlength="120" class="field-input" autocomplete="off">
                    <x-input-error :messages="$errors->get('name')" />
                </div>
                <div class="sm:col-span-2">
                    <label for="email" class="field-label">E-mailadres *</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $account->email) }}" required maxlength="160" class="field-input" autocomplete="off">
                    <x-input-error :messages="$errors->get('email')" />
                </div>
                <div>
                    <label for="employee_number" class="field-label">Personeelsnummer</label>
                    <input id="employee_number" name="employee_number" value="{{ old('employee_number', $account->employee_number) }}" maxlength="30" class="field-input">
                    <x-input-error :messages="$errors->get('employee_number')" />
                </div>
                <div>
                    <label for="job_title" class="field-label">Functie</label>
                    <input id="job_title" name="job_title" value="{{ old('job_title', $account->job_title) }}" maxlength="100" class="field-input">
                    <x-input-error :messages="$errors->get('job_title')" />
                </div>
                <div>
                    <label for="phone" class="field-label">Telefoon</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone', $account->phone) }}" maxlength="40" class="field-input">
                    <x-input-error :messages="$errors->get('phone')" />
                </div>
                <div>
                    <label for="contract_hours" class="field-label">Contracturen per week</label>
                    <input id="contract_hours" type="number" min="0" max="60" name="contract_hours" value="{{ old('contract_hours', $account->contract_hours) }}" class="field-input num">
                    <x-input-error :messages="$errors->get('contract_hours')" />
                </div>
                <div>
                    <label for="leave_hours_per_year" class="field-label">Verlofuren per jaar</label>
                    <input id="leave_hours_per_year" type="number" step="0.5" min="0" name="leave_hours_per_year" value="{{ old('leave_hours_per_year', $account->leave_hours_per_year !== null ? (float) $account->leave_hours_per_year : null) }}" placeholder="Automatisch" class="field-input num">
                    <x-input-error :messages="$errors->get('leave_hours_per_year')" />
                </div>

                @if ($editing)
                    <label class="flex items-center gap-3 sm:col-span-2">
                        <input type="hidden" name="active" value="{{ $isSelf ? 1 : 0 }}">
                        <input type="checkbox" name="active" value="1" @checked(old('active', $account->active)) @disabled($isSelf) class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                        <span class="font-semibold text-ink-900">Actief (kan inloggen)</span>
                    </label>
                @else
                    <label class="flex items-start gap-3 rounded-xl bg-brand-50 p-4 sm:col-span-2">
                        <input type="checkbox" name="send_invite" value="1" checked class="mt-1 h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                        <span><span class="block font-semibold text-ink-900">Stuur direct een uitnodiging</span><span class="text-sm text-ink-600">De gebruiker stelt zelf een wachtwoord in via de e-maillink.</span></span>
                    </label>
                @endif
            </div>

            <div class="mt-8 flex gap-3 border-t border-ink-100 pt-6">
                <button type="submit" class="btn-primary">{{ $editing ? 'Opslaan' : 'Account aanmaken' }}</button>
                <a href="{{ route('admin.accounts.index') }}" class="btn-ghost">Annuleren</a>
            </div>
        </form>

        @if ($editing)
            <aside class="space-y-4">
                <div class="card p-5 text-[0.9375rem]">
                    <h2 class="font-semibold">Account</h2>
                    <dl class="mt-3 space-y-1.5 text-ink-600">
                        <div class="flex justify-between gap-2"><dt>Aangemaakt</dt><dd class="num">{{ $account->created_at?->format('d-m-Y') }}</dd></div>
                        <div class="flex justify-between gap-2"><dt>Laatst ingelogd</dt><dd class="num">{{ $account->last_login_at?->format('d-m-Y H:i') ?? '—' }}</dd></div>
                    </dl>
                    @if ($account->active)
                        <form method="POST" action="{{ route('admin.accounts.invite', $account) }}" class="mt-4">
                            @csrf
                            <button class="btn-secondary btn-sm w-full"><x-icon name="send" :size="16" /> Wachtwoordlink sturen</button>
                        </form>
                    @endif
                </div>

                @unless ($isSelf)
                    <form method="POST" action="{{ route('admin.accounts.destroy', $account) }}" class="card border-red-200 p-5"
                          data-confirm="{{ $account->name }} definitief verwijderen? Dit kan niet ongedaan worden gemaakt.">
                        @csrf @method('DELETE')
                        <h2 class="font-semibold text-red-800">Definitief verwijderen</h2>
                        <p class="mt-1 text-sm text-ink-600">Bijv. bij een AVG-verzoek. Loonstroken, verlof en inbox worden verwijderd; diensten worden open diensten. Liever tijdelijk blokkeren? Zet het account op inactief.</p>
                        <label for="confirm_name" class="field-label mt-4">Typ <strong>{{ $account->name }}</strong> ter bevestiging</label>
                        <input id="confirm_name" name="confirm_name" autocomplete="off" class="field-input" required>
                        <x-input-error :messages="$errors->get('confirm_name')" />
                        <button class="btn-danger btn-sm mt-4 w-full"><x-icon name="trash" :size="16" /> Verwijderen</button>
                        <p class="mt-2 text-xs text-ink-500">Je moet daarna je wachtwoord bevestigen.</p>
                    </form>
                @endunless
            </aside>
        @endif
    </div>
</x-layouts.app>

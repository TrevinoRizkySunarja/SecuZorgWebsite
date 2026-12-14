<section class="card p-6" aria-labelledby="wachtwoord">
    <h2 id="wachtwoord" class="text-xl font-semibold">Wachtwoord wijzigen</h2>
    <p class="mt-1 text-ink-500">Minimaal 12 tekens, met hoofdletter, kleine letter, cijfer en leesteken.</p>

    @if (session('status') === 'password-updated')
        <div role="status" class="mt-5 flex items-center gap-2 rounded-xl bg-care-50 px-4 py-3 font-medium text-care-700">
            <x-icon name="check" /> Je wachtwoord is gewijzigd.
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('put')

        <div>
            <label for="current_password" class="field-label">Huidig wachtwoord</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="field-input" required>
            <x-input-error :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div>
            <label for="new_password" class="field-label">Nieuw wachtwoord</label>
            <input id="new_password" name="password" type="password" autocomplete="new-password" minlength="12" class="field-input" required>
            <x-input-error :messages="$errors->updatePassword->get('password')" />
        </div>

        <div>
            <label for="password_confirmation" class="field-label">Herhaal nieuw wachtwoord</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="field-input" required>
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>

        <button type="submit" class="btn-primary">Wachtwoord opslaan</button>
    </form>
</section>

<x-layouts.guest title="Wachtwoord instellen">
    <h1 class="text-3xl font-semibold">Wachtwoord instellen</h1>
    <p class="mt-2 text-ink-500">Kies een sterk wachtwoord: minimaal 12 tekens, met hoofdletter, kleine letter, cijfer en leesteken.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="field-label">E-mailadres</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="username" class="field-input">
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <label for="password" class="field-label">Nieuw wachtwoord</label>
            <input id="password" type="password" name="password" required autofocus autocomplete="new-password" minlength="12" class="field-input" aria-describedby="password-hint">
            <p id="password-hint" class="field-hint">Tip: gebruik een zin, bijvoorbeeld drie losse woorden met een cijfer en leesteken.</p>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <label for="password_confirmation" class="field-label">Herhaal wachtwoord</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="field-input">
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <button type="submit" class="btn-primary w-full">Wachtwoord opslaan</button>
    </form>
</x-layouts.guest>

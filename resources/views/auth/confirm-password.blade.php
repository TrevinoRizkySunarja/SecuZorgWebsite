<x-layouts.guest title="Bevestig je wachtwoord">
    <h1 class="text-3xl font-semibold">Even bevestigen</h1>
    <p class="mt-2 text-ink-500">Dit is een beveiligd onderdeel. Bevestig je wachtwoord om verder te gaan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <label for="password" class="field-label">Wachtwoord</label>
            <input id="password" type="password" name="password" required autofocus autocomplete="current-password" class="field-input">
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <button type="submit" class="btn-primary w-full">Bevestigen</button>
    </form>
</x-layouts.guest>

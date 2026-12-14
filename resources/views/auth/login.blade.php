<x-layouts.guest title="Inloggen">
    <h1 class="text-3xl font-semibold">Welkom terug</h1>
    <p class="mt-2 text-ink-500">Log in op het SecuZorg portaal voor medewerkers en leidinggevenden.</p>

    @if (session('status'))
        <div role="status" class="mt-6 rounded-xl border border-care-100 bg-care-50 px-4 py-3 text-[0.9375rem] font-medium text-care-700">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" novalidate>
        @csrf

        <div>
            <label for="email" class="field-label">E-mailadres</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email"
                   class="field-input" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="field-label">Wachtwoord</label>
                <a href="{{ route('password.request') }}" class="mb-1.5 text-sm font-semibold text-brand-600 hover:text-brand-700">Vergeten?</a>
            </div>
            <input id="password" type="password" name="password" required autocomplete="current-password" class="field-input">
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="flex items-center gap-2.5 text-[0.9375rem] text-ink-700">
            <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
            Ingelogd blijven op dit apparaat
        </label>

        <button type="submit" class="btn-primary w-full">Inloggen <x-icon name="arrow-right" :size="18" /></button>
    </form>

    <p class="mt-8 flex items-start gap-2 rounded-xl bg-white p-4 text-sm text-ink-500 ring-1 ring-ink-100">
        <x-icon name="info" :size="18" class="mt-0.5 text-brand-600" />
        Nog geen account? Je leidinggevende maakt je account aan en stuurt je een uitnodiging per e-mail.
    </p>
</x-layouts.guest>

<x-layouts.guest title="Wachtwoord vergeten">
    <h1 class="text-3xl font-semibold">Wachtwoord vergeten</h1>
    <p class="mt-2 text-ink-500">Vul je e-mailadres in. Je ontvangt een link om een nieuw wachtwoord in te stellen.</p>

    @if (session('status'))
        <div role="status" class="mt-6 rounded-xl border border-care-100 bg-care-50 px-4 py-3 text-[0.9375rem] font-medium text-care-700">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <label for="email" class="field-label">E-mailadres</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field-input">
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <button type="submit" class="btn-primary w-full">Stuur link</button>
    </form>

    <a href="{{ route('login') }}" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600 hover:text-brand-700">
        <x-icon name="chevron-left" :size="16" /> Terug naar inloggen
    </a>
</x-layouts.guest>

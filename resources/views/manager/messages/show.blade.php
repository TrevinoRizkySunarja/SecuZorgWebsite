<x-layouts.app title="Bericht">
    <a href="{{ route('manager.messages.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Berichten</a>

    <div class="grid max-w-5xl gap-6 lg:grid-cols-[1fr_18rem]">
        <article class="card p-6 sm:p-8">
            <p class="eyebrow">{{ $message->subjectLabel() }}</p>
            <h1 class="mt-2 text-2xl font-semibold">{{ $message->name }}</h1>
            <p class="num text-sm text-ink-500">{{ $message->created_at->translatedFormat('l j F Y, H:i') }}</p>
            {{-- Blade escapet alle invoer; nl2br pas ná escapen (geen XSS via het contactformulier). --}}
            <div class="mt-6 whitespace-pre-line break-words text-[1.0625rem] text-ink-800">{{ $message->message }}</div>
        </article>

        <aside class="card h-fit p-6">
            <h2 class="font-semibold">Contactgegevens</h2>
            <dl class="mt-4 space-y-3 text-[0.9375rem]">
                @if ($message->organisation)
                    <div><dt class="text-sm text-ink-500">Organisatie</dt><dd class="font-semibold text-ink-900">{{ $message->organisation }}</dd></div>
                @endif
                <div><dt class="text-sm text-ink-500">E-mail</dt><dd><a href="mailto:{{ $message->email }}" class="break-all font-semibold text-brand-600">{{ $message->email }}</a></dd></div>
                @if ($message->phone)
                    <div><dt class="text-sm text-ink-500">Telefoon</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $message->phone) }}" class="num font-semibold text-brand-600">{{ $message->phone }}</a></dd></div>
                @endif
            </dl>
            <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subjectLabel()) }}" class="btn-primary mt-6 w-full"><x-icon name="mail" :size="18" /> Beantwoorden</a>
        </aside>
    </div>
</x-layouts.app>

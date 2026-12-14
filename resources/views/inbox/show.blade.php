<x-layouts.app :title="$message->subject">
    <a href="{{ $isSender ? route('manager.outbox.index') : route('inbox.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> {{ $isSender ? 'Verzonden' : 'Inbox' }}</a>

    <div class="max-w-3xl space-y-5">
        @if ($message->parent)
            <a href="{{ route('inbox.show', $message->parent) }}" class="flex items-center gap-2 rounded-xl bg-ink-50 px-4 py-3 text-sm text-ink-600 hover:bg-ink-100">
                <x-icon name="chevron-left" :size="16" /> In antwoord op: <strong class="truncate text-ink-800">{{ $message->parent->subject }}</strong>
            </a>
        @endif

        <article class="card p-6 sm:p-8">
            <header class="flex flex-col gap-4 border-b border-ink-100 pb-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-center gap-3">
                    @if ($message->sender)<x-avatar :user="$message->sender" />@endif
                    <div>
                        <p class="font-semibold text-ink-900">{{ $message->sender?->name ?? 'Verwijderde gebruiker' }}</p>
                        <p class="text-sm text-ink-500">{{ $message->sender?->role->label() }} · {{ ucfirst($message->created_at->translatedFormat('l j F Y, H:i')) }}</p>
                    </div>
                </div>
                @if ($message->important)<span class="badge self-start bg-red-50 text-red-800"><x-icon name="alert" :size="14" /> Belangrijk</span>@endif
            </header>
            <h1 class="mt-5 text-2xl font-semibold">{{ $message->subject }}</h1>
            {{-- Blade escapet; whitespace-pre-line behoudt regels zonder HTML toe te staan. --}}
            <div class="mt-4 whitespace-pre-line break-words text-[1.0625rem] leading-relaxed text-ink-800">{{ $message->body }}</div>
        </article>

        @foreach ($replies as $reply)
            <article class="card ml-0 border-l-4 border-l-brand-600 p-5 sm:ml-8">
                <p class="text-sm text-ink-500"><strong class="text-ink-900">{{ $reply->sender?->name ?? 'Verwijderde gebruiker' }}</strong> · {{ $reply->created_at->translatedFormat('j M Y, H:i') }}</p>
                <div class="mt-2 whitespace-pre-line break-words text-ink-800">{{ $reply->body }}</div>
            </article>
        @endforeach

        @if ($canReply)
            <form method="POST" action="{{ route('inbox.reply', $message) }}" class="card p-6">
                @csrf
                <label for="body" class="field-label">Antwoord aan {{ $message->sender->firstName() }}</label>
                <textarea id="body" name="body" rows="4" required maxlength="5000" class="field-input" placeholder="Typ je antwoord…">{{ old('body') }}</textarea>
                <x-input-error :messages="$errors->get('body')" />
                <button type="submit" class="btn-primary mt-4"><x-icon name="send" :size="18" /> Versturen</button>
            </form>
        @elseif (! $isSender && ! $message->sender?->active)
            <p class="text-sm text-ink-500">Je kunt niet antwoorden: de afzender is niet meer actief.</p>
        @endif
    </div>
</x-layouts.app>

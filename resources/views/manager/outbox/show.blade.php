@php($read = $recipients->whereNotNull('pivot.read_at'))
<x-layouts.app :title="$message->subject">
    <a href="{{ route('manager.outbox.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Verzonden</a>

    <div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        <div class="space-y-5">
            <article class="card p-6 sm:p-8">
                <p class="text-sm text-ink-500">Verstuurd {{ $message->created_at->translatedFormat('l j F Y, H:i') }}</p>
                <h1 class="mt-2 flex flex-wrap items-center gap-2 text-2xl font-semibold">
                    {{ $message->subject }}
                    @if ($message->important)<span class="badge bg-red-50 text-red-800">Belangrijk</span>@endif
                </h1>
                <div class="mt-4 whitespace-pre-line break-words text-[1.0625rem] leading-relaxed text-ink-800">{{ $message->body }}</div>
            </article>

            <section aria-labelledby="antwoorden">
                <h2 id="antwoorden" class="mb-3 text-lg font-semibold">Antwoorden ({{ $replies->count() }})</h2>
                @forelse ($replies as $reply)
                    <a href="{{ route('inbox.show', $reply) }}" class="card mb-3 block border-l-4 border-l-brand-600 p-5 hover:shadow-lift">
                        <p class="text-sm text-ink-500"><strong class="text-ink-900">{{ $reply->sender?->name ?? 'Verwijderde gebruiker' }}</strong> · {{ $reply->created_at->translatedFormat('j M, H:i') }}</p>
                        <p class="mt-1 line-clamp-3 whitespace-pre-line text-ink-800">{{ $reply->body }}</p>
                    </a>
                @empty
                    <p class="text-ink-500">Nog geen antwoorden.</p>
                @endforelse
            </section>
        </div>

        <aside class="card h-fit p-6">
            <h2 class="text-lg font-semibold">Ontvangers</h2>
            <p class="num mt-1 text-sm text-ink-500">{{ $read->count() }} van {{ $recipients->count() }} gelezen</p>
            <ul class="mt-4 max-h-[28rem] space-y-2 overflow-y-auto">
                @foreach ($recipients as $recipient)
                    <li class="flex items-center gap-3">
                        <x-avatar :user="$recipient" size="sm" />
                        <span class="min-w-0 flex-1 truncate text-[0.9375rem] font-semibold text-ink-900">{{ $recipient->name }}</span>
                        @if ($recipient->pivot->read_at)
                            <span class="badge bg-care-50 text-care-700" title="Gelezen {{ \Illuminate\Support\Carbon::parse($recipient->pivot->read_at)->format('d-m H:i') }}"><x-icon name="check" :size="12" /> Gelezen</span>
                        @else
                            <span class="badge bg-ink-100 text-ink-600">Ongelezen</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </aside>
    </div>
</x-layouts.app>

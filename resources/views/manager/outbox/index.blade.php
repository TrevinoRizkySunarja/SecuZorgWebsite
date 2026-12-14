<x-layouts.app title="Verzonden berichten">
    <a href="{{ route('inbox.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Inbox</a>
    <x-page-header title="Verzonden berichten" subtitle="Zie per bericht wie het al gelezen heeft.">
        <x-slot:actions>
            <a href="{{ route('manager.outbox.create') }}" class="btn-primary"><x-icon name="plus" :size="18" /> Nieuw bericht</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        @if ($messages->isEmpty())
            <x-empty title="Nog niets verstuurd" icon="send"><a href="{{ route('manager.outbox.create') }}" class="font-semibold text-brand-600">Stuur je eerste bericht</a>.</x-empty>
        @else
            <ul class="divide-y divide-ink-100">
                @foreach ($messages as $message)
                    @php($pct = $message->recipients_count ? round($message->read_count / $message->recipients_count * 100) : 0)
                    <li>
                        <a href="{{ route('manager.outbox.show', $message) }}" class="flex flex-col gap-2 px-5 py-4 hover:bg-ink-50/60 sm:flex-row sm:items-center sm:gap-6">
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-2 font-semibold text-ink-900">
                                    @if ($message->important)<span class="badge bg-red-50 text-red-800">Belangrijk</span>@endif
                                    <span class="truncate">{{ $message->subject }}</span>
                                </span>
                                <span class="block truncate text-sm text-ink-500">{{ $message->excerpt(90) }}</span>
                            </span>
                            <span class="w-44 shrink-0">
                                <span class="num flex justify-between text-sm"><span class="text-ink-500">Gelezen</span><span class="font-semibold text-ink-900">{{ $message->read_count }}/{{ $message->recipients_count }}</span></span>
                                <svg class="mt-1 h-1.5 w-full overflow-hidden rounded-full" aria-hidden="true" preserveAspectRatio="none">
                                    <rect width="100%" height="100%" rx="3" class="fill-ink-100" />
                                    <rect width="{{ $pct }}%" height="100%" rx="3" class="fill-care-600" />
                                </svg>
                            </span>
                            <span class="num shrink-0 text-sm text-ink-500 sm:w-24 sm:text-right">{{ $message->created_at->translatedFormat('j M, H:i') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
    <div class="mt-5">{{ $messages->links() }}</div>
</x-layouts.app>

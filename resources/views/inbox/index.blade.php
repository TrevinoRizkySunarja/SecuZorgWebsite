<x-layouts.app title="Inbox">
    <x-page-header title="Inbox" :subtitle="$unread ? $unread.' ongelezen '.($unread === 1 ? 'bericht' : 'berichten') : 'Alles gelezen'">
        @if (auth()->user()->isManager())
            <x-slot:actions>
                <a href="{{ route('manager.outbox.index') }}" class="btn-secondary"><x-icon name="send" :size="18" /> Verzonden</a>
                <a href="{{ route('manager.outbox.create') }}" class="btn-primary"><x-icon name="plus" :size="18" /> Nieuw bericht</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <nav aria-label="Filter" class="mb-4 flex gap-2">
        @foreach (['alle' => 'Alle berichten', 'ongelezen' => 'Ongelezen'] as $key => $label)
            <a href="{{ route('inbox.index', $key === 'alle' ? [] : ['filter' => $key]) }}" @if ($filter === $key) aria-current="page" @endif
               class="rounded-full px-4 py-1.5 text-sm font-semibold {{ $filter === $key ? 'bg-ink-900 text-white' : 'bg-white text-ink-700 ring-1 ring-ink-200 hover:bg-ink-50' }}">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="card overflow-hidden">
        @if ($messages->isEmpty())
            <x-empty :title="$filter === 'ongelezen' ? 'Geen ongelezen berichten' : 'Je inbox is leeg'" icon="mail">Berichten van je leidinggevende verschijnen hier.</x-empty>
        @else
            <ul class="divide-y divide-ink-100">
                @foreach ($messages as $message)
                    @php($unreadItem = $message->pivot->read_at === null)
                    <li>
                        <a href="{{ route('inbox.show', $message) }}" class="flex items-start gap-4 px-5 py-4 hover:bg-ink-50/60 {{ $unreadItem ? 'bg-brand-50/40' : '' }}">
                            @if ($message->sender)
                                <x-avatar :user="$message->sender" size="sm" />
                            @else
                                <span class="grid h-8 w-8 place-items-center rounded-full bg-ink-100 text-ink-500"><x-icon name="user" :size="16" /></span>
                            @endif
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-baseline justify-between gap-x-4">
                                    <span class="{{ $unreadItem ? 'font-bold text-ink-900' : 'font-semibold text-ink-800' }}">
                                        @if ($unreadItem)<span class="mr-1.5 inline-block h-2 w-2 rounded-full bg-sky-400 align-middle"></span><span class="sr-only">Ongelezen: </span>@endif
                                        {{ $message->sender?->name ?? 'Verwijderde gebruiker' }}
                                    </span>
                                    <span class="num text-sm text-ink-500">{{ $message->created_at->isToday() ? $message->created_at->format('H:i') : $message->created_at->translatedFormat('j M') }}</span>
                                </span>
                                <span class="mt-0.5 flex items-center gap-2 {{ $unreadItem ? 'font-semibold text-ink-900' : 'text-ink-800' }}">
                                    @if ($message->important)<span class="badge bg-red-50 text-red-800">Belangrijk</span>@endif
                                    <span class="truncate">{{ $message->subject }}</span>
                                </span>
                                <span class="mt-0.5 block truncate text-sm text-ink-500">{{ $message->excerpt() }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
    <div class="mt-5">{{ $messages->links() }}</div>
</x-layouts.app>

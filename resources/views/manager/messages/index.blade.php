<x-layouts.app title="Berichten">
    <x-page-header title="Berichten" subtitle="Aanvragen via het contactformulier op de website." />

    <div class="card overflow-hidden">
        @if ($messages->isEmpty())
            <x-empty title="Nog geen berichten" icon="inbox">Berichten via het contactformulier verschijnen hier.</x-empty>
        @else
            <ul class="divide-y divide-ink-100">
                @foreach ($messages as $message)
                    <li>
                        <a href="{{ route('manager.messages.show', $message) }}" class="flex items-start gap-4 px-5 py-4 hover:bg-ink-50/60">
                            <span class="mt-2 h-2.5 w-2.5 shrink-0 rounded-full {{ $message->read_at ? 'bg-transparent' : 'bg-sky-400' }}" @unless ($message->read_at) aria-label="Ongelezen" @endunless></span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-baseline justify-between gap-x-4">
                                    <span class="{{ $message->read_at ? 'font-semibold text-ink-800' : 'font-bold text-ink-900' }}">{{ $message->name }}@if ($message->organisation) <span class="font-normal text-ink-500">· {{ $message->organisation }}</span>@endif</span>
                                    <span class="num text-sm text-ink-500">{{ $message->created_at->translatedFormat('j M, H:i') }}</span>
                                </span>
                                <span class="mt-0.5 block text-sm font-semibold text-brand-700">{{ $message->subjectLabel() }}</span>
                                <span class="mt-1 block truncate text-[0.9375rem] text-ink-600">{{ $message->message }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
    <div class="mt-5">{{ $messages->links() }}</div>
</x-layouts.app>

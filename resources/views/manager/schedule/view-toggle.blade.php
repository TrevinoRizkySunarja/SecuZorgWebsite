<nav aria-label="Weergave" class="flex items-center gap-1 rounded-xl border border-ink-200 bg-white p-1 shadow-sm">
    <a href="{{ route('manager.schedule.index', ['week' => \App\Support\Week::containing(\Carbon\CarbonImmutable::parse($date))->key()]) }}"
       class="rounded-lg px-3 py-1.5 text-sm font-semibold {{ $active === 'week' ? 'bg-ink-900 text-white' : 'text-ink-700 hover:bg-ink-100' }}" @if ($active === 'week') aria-current="page" @endif>Week</a>
    <a href="{{ route('manager.schedule.day', ['datum' => $date]) }}"
       class="rounded-lg px-3 py-1.5 text-sm font-semibold {{ $active === 'day' ? 'bg-ink-900 text-white' : 'text-ink-700 hover:bg-ink-100' }}" @if ($active === 'day') aria-current="page" @endif>Dag · per halfuur</a>
</nav>

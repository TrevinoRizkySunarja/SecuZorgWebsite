@php($extra = $extra ?? [])
<nav aria-label="Week kiezen" class="flex items-center gap-1 rounded-xl border border-ink-200 bg-white p-1 shadow-sm">
    <a href="{{ route($route, ['week' => $week->previous()->key()] + $extra) }}" class="grid h-9 w-9 place-items-center rounded-lg text-ink-700 hover:bg-ink-100" aria-label="Vorige week"><x-icon name="chevron-left" /></a>
    <a href="{{ route($route, ['week' => \App\Support\Week::current()->key()] + $extra) }}" class="rounded-lg px-3 py-1.5 text-sm font-semibold {{ $week->isCurrent() ? 'bg-brand-50 text-brand-700' : 'text-ink-700 hover:bg-ink-100' }}" @if ($week->isCurrent()) aria-current="date" @endif>Deze week</a>
    <a href="{{ route($route, ['week' => $week->next()->key()] + $extra) }}" class="grid h-9 w-9 place-items-center rounded-lg text-ink-700 hover:bg-ink-100" aria-label="Volgende week"><x-icon name="chevron-right" /></a>
</nav>

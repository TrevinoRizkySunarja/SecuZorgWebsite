{{-- Eén dienst als rij: datum-blok, tijden, locatie. Verwacht $shift. --}}
<div class="flex items-center gap-4 rounded-xl border border-l-4 border-ink-100 p-3.5 loc-{{ $shift->location->colorKey() }}">
    <div class="w-14 shrink-0 text-center">
        <p class="text-xs font-semibold uppercase text-ink-500">{{ $shift->starts_at->translatedFormat('D') }}</p>
        <p class="num font-display text-2xl font-semibold leading-none text-ink-900">{{ $shift->starts_at->format('j') }}</p>
        <p class="text-xs text-ink-500">{{ $shift->starts_at->translatedFormat('M') }}</p>
    </div>
    <div class="min-w-0 flex-1">
        <p class="num font-semibold text-ink-900">
            {{ $shift->timeRange() }}
            @if ($shift->crossesMidnight()) <span class="ml-1 inline-flex items-center gap-1 text-xs font-semibold text-ink-500"><x-icon name="moon" :size="14" /> nacht</span> @endif
        </p>
        <p class="truncate text-sm text-ink-600">{{ $shift->location->name }}@if ($shift->post) · {{ $shift->post }}@endif</p>
    </div>
    @if ($shift->isNow())
        <span class="badge bg-care-600 text-white">Nu bezig</span>
    @else
        <span class="num hidden text-sm font-semibold text-ink-500 sm:block">{{ str_replace('.', ',', $shift->netHours()) }} u</span>
    @endif
</div>

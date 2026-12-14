{{-- Dienst in het weekraster. data-* attributen worden gebruikt door drag & drop (resources/js/roster-dnd.js). --}}
<a href="{{ route('manager.shifts.edit', $shift) }}" draggable="false"
   data-shift
   data-shift-id="{{ $shift->id }}"
   data-start="{{ $shift->starts_at->format('Y-m-d H:i') }}"
   data-end="{{ $shift->ends_at->format('Y-m-d H:i') }}"
   data-break="{{ $shift->break_minutes }}"
   data-user-id="{{ $shift->user_id }}"
   data-version="{{ $shift->updated_at?->getTimestamp() }}"
   data-move-url="{{ route('manager.shifts.move', $shift) }}"
   class="roster-chip mb-1 block cursor-grab touch-none select-none rounded-lg border-l-4 px-2 py-1.5 text-left text-xs leading-tight transition hover:shadow-card loc-{{ $shift->location->colorKey() }} {{ $shift->isPublished() ? '' : 'outline outline-1 -outline-offset-1 outline-dashed outline-amber-600' }}"
   title="{{ $shift->location->name }}{{ $shift->post ? ' · '.$shift->post : '' }}{{ $shift->isPublished() ? '' : ' (concept)' }} — sleep naar een andere dag of medewerker">
    <span class="num block font-semibold text-ink-900" data-time>{{ $shift->timeRange() }}</span>
    <span class="block truncate text-ink-600">{{ $shift->post ?? $shift->location->name }}</span>
    @unless ($shift->isPublished())
        <span class="mt-0.5 block font-semibold text-amber-800">Concept</span>
    @endunless
</a>

{{-- Dienst als balk op de dag-tijdlijn. Gebruikt door resources/js/roster-dnd.js. --}}
<button type="button"
        data-shift
        data-shift-id="{{ $shift->id }}"
        data-start="{{ $shift->starts_at->format('Y-m-d H:i') }}"
        data-end="{{ $shift->ends_at->format('Y-m-d H:i') }}"
        data-break="{{ $shift->break_minutes }}"
        data-user-id="{{ $shift->user_id }}"
        data-version="{{ $shift->updated_at?->getTimestamp() }}"
        data-move-url="{{ route('manager.shifts.move', $shift) }}"
        data-edit-url="{{ route('manager.shifts.edit', $shift) }}"
        class="tl-bar loc-{{ $shift->location->colorKey() }} {{ $shift->isPublished() ? '' : 'tl-bar-draft' }}"
        aria-label="{{ $shift->user?->name ?? 'Open dienst' }}, {{ $shift->location->name }}, {{ $shift->timeRange() }}. Pijltjes om te verplaatsen, Enter om te openen."
        title="{{ $shift->location->name }}{{ $shift->post ? ' · '.$shift->post : '' }}{{ $shift->isPublished() ? '' : ' (concept)' }}">
    <span data-handle="start" class="tl-handle left-0" aria-hidden="true"></span>
    <span class="pointer-events-none min-w-0 flex-1 truncate px-2 text-left">
        <span class="num block truncate text-xs font-semibold text-ink-900" data-time>{{ $shift->timeRange() }}</span>
        <span class="block truncate text-[0.7rem] text-ink-600">{{ $shift->post ?? $shift->location->name }}{{ $shift->isPublished() ? '' : ' · concept' }}</span>
    </span>
    <span data-handle="end" class="tl-handle right-0" aria-hidden="true"></span>
</button>

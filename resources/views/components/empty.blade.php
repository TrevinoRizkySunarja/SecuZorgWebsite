@props(['title', 'icon' => 'info'])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 py-12 text-center']) }}>
    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-ink-100 text-ink-500">
        <x-icon :name="$icon" :size="22" />
    </span>
    <p class="mt-4 font-display text-lg font-semibold text-ink-900">{{ $title }}</p>
    @if (trim($slot))
        <div class="mt-1 max-w-md text-ink-500">{{ $slot }}</div>
    @endif
</div>

@props(['label', 'value', 'icon' => null, 'hint' => null, 'tone' => 'brand'])
@php($tones = ['brand' => 'bg-brand-50 text-brand-600', 'care' => 'bg-care-50 text-care-600', 'amber' => 'bg-amber-50 text-amber-700', 'ink' => 'bg-ink-100 text-ink-600'])
<div {{ $attributes->merge(['class' => 'card p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-semibold text-ink-500">{{ $label }}</p>
        @if ($icon)
            <span class="grid h-9 w-9 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['brand'] }}">
                <x-icon :name="$icon" :size="18" />
            </span>
        @endif
    </div>
    <p class="num mt-2 font-display text-3xl font-semibold text-ink-900">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-sm text-ink-500">{{ $hint }}</p>
    @endif
</div>

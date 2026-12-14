@props(['variant' => 'dark', 'compact' => false])
@php($onDark = $variant === 'light')
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg width="34" height="40" viewBox="0 0 34 40" aria-hidden="true" class="shrink-0">
        <path d="M17 1.5 2.5 7v11c0 9.6 6.2 17.4 14.5 20.5C25.3 35.4 31.5 27.6 31.5 18V7L17 1.5Z" fill="#1D5EAB"/>
        <path d="M17 1.5V38.5C25.3 35.4 31.5 27.6 31.5 18V7L17 1.5Z" fill="#174C8C"/>
        <path d="M17 12.5c-1.9-2.6-6.5-2-6.5 1.9 0 3.6 6.5 7.6 6.5 7.6s6.5-4 6.5-7.6c0-3.9-4.6-4.5-6.5-1.9Z" fill="#fff"/>
        <path d="M10.5 27h13" stroke="#2EA3F2" stroke-width="2.2" stroke-linecap="round"/>
    </svg>
    @unless ($compact)
        <span class="flex flex-col leading-none">
            <span class="font-display text-[1.2rem] font-bold tracking-tight {{ $onDark ? 'text-white' : 'text-ink-900' }}">SecuZorg</span>
            <span class="mt-1 text-[0.68rem] font-semibold uppercase tracking-[0.22em] {{ $onDark ? 'text-sky-300' : 'text-brand-600' }}">Group</span>
        </span>
    @endunless
</span>

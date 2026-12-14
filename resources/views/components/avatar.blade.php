@props(['user', 'size' => 'md'])
@php($sizes = ['sm' => 'h-8 w-8 text-xs', 'md' => 'h-10 w-10 text-sm', 'lg' => 'h-14 w-14 text-lg'])
<span {{ $attributes->merge(['class' => 'grid shrink-0 place-items-center rounded-full bg-brand-100 font-display font-semibold text-brand-700 '.($sizes[$size] ?? $sizes['md'])]) }} aria-hidden="true">
    {{ $user->initials() }}
</span>

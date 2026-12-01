@props(['user' => null, 'initials' => null, 'size' => 'md'])
@php($text = $initials ?? $user?->initials() ?? '?')
<span {{ $attributes->class(['inline-flex shrink-0 items-center justify-center border-2 border-ink bg-primary-container font-display text-on-primary-container', 'h-[40px] w-[40px] text-[10px]' => $size === 'md', 'h-[28px] w-[28px] text-[8px]' => $size === 'sm', 'h-[56px] w-[56px] text-[16px]' => $size === 'lg']) }} aria-hidden="true">{{ $text }}</span>

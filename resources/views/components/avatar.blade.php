@props(['user' => null, 'initials' => null, 'size' => 'md'])
@php($text = $initials ?? $user?->initials() ?? '?')
<span {{ $attributes->class(['inline-flex shrink-0 items-center justify-center rounded border-2 border-outline-variant bg-surface-inset font-label font-bold text-primary', 'h-[40px] w-[40px] text-[14px]' => $size === 'md', 'h-[32px] w-[32px] text-[12px]' => $size === 'sm', 'h-[56px] w-[56px] text-[20px]' => $size === 'lg']) }} aria-hidden="true">{{ $text }}</span>

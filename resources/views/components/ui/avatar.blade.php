@props([
    'user',
    'size' => 'md',
])

@php
    $sizeClasses = match ($size) {
        'xs' => 'h-7 w-7 text-[11px]',
        'sm' => 'h-9 w-9 text-xs',
        'lg' => 'h-14 w-14 text-lg',
        'xl' => 'h-20 w-20 text-2xl',
        default => 'h-10 w-10 text-sm',
    };
@endphp

@if ($user?->avatar_url)
    <img
        src="{{ $user->avatar_url }}"
        alt="{{ $user->name }}"
        {{ $attributes->merge(['class' => "{$sizeClasses} rounded-full object-cover ring-2 ring-white shadow-sm shrink-0"]) }}
    >
@else
    <div {{ $attributes->merge(['class' => "{$sizeClasses} rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 text-white font-heading font-bold flex items-center justify-center ring-2 ring-white shadow-sm shrink-0"]) }}>
        {{ $user?->initials ?? 'U' }}
    </div>
@endif

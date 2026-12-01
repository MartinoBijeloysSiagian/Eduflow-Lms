@props([
    'tone' => 'slate',
])

@php
    $toneClasses = match ($tone) {
        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'amber' => 'bg-amber-50 text-amber-800 border-amber-200/80',
        'indigo' => 'bg-indigo-50 text-[#4F46E5] border-indigo-200/80',
        'rose' => 'bg-rose-50 text-rose-700 border-rose-200/80',
        default => 'bg-slate-100 text-slate-600 border-slate-200/80',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold border {$toneClasses}"]) }}>
    {{ $slot }}
</span>

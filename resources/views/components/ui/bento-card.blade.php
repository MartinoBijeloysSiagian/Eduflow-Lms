@props([
    'padding' => 'p-5',
])

<div {{ $attributes->merge(['class' => "bento-card rounded-2xl {$padding}"]) }}>
    {{ $slot }}
</div>

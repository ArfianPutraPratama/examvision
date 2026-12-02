@props([
    'variant' => 'neutral',
    'label' => '',
])

@php
    $styles = match ($variant) {
        'online' => 'border-emerald-200 bg-emerald-50/90 text-emerald-700',
        'warning' => 'border-amber-200 bg-amber-50/90 text-amber-800',
        'offline' => 'border-rose-200 bg-rose-50/90 text-rose-700',
        default => 'border-slate-200 bg-slate-100/80 text-slate-600',
    };

    $dot = match ($variant) {
        'online' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'offline' => 'bg-rose-500',
        default => 'bg-slate-400',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-medium whitespace-nowrap {$styles}"]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>
    {{ $label ?: $slot }}
</span>

@props(['label' => 'DEMO'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-md border border-amber-200/90 bg-amber-50/90 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-amber-700 uppercase']) }}>
    {{ $label }}
</span>

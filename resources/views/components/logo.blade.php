@props(['light' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <svg viewBox="0 0 32 28" class="h-7 w-8 shrink-0" aria-hidden="true">
        <path d="M2 26 L13 6 L18 15 L21 10 L30 26 Z" fill="{{ $light ? 'var(--color-mist)' : 'var(--color-pine)' }}"/>
        <path d="M13 6 L16.2 11.8 L13 10.4 L10.6 11.4 Z" fill="var(--color-blaze)"/>
    </svg>
    <span class="font-display text-[1.55rem] leading-none font-extrabold {{ $light ? 'text-mist' : 'text-pine' }}" style="font-stretch: 70%">BeWild<span class="sr-only"> Outdoor</span></span>
</span>

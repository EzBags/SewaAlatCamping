@props(['light' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <svg viewBox="0 0 34 26" class="h-7 w-9 shrink-0" aria-hidden="true">
        <circle cx="25" cy="7" r="4.5" fill="var(--color-blaze)"/>
        <path d="M1 25 L12 9 L17 16 L21 11 L33 25 Z" fill="var(--color-sage)"/>
        <path d="M1 25 L12 9 L19 19 L14 25 Z" fill="{{ $light ? 'var(--color-paper)' : 'var(--color-moss)' }}"/>
    </svg>
    <span class="font-display text-[1.45rem] leading-none font-semibold tracking-tight {{ $light ? 'text-white' : 'text-pine' }}">BeWild<span class="sr-only"> Outdoor</span></span>
</span>

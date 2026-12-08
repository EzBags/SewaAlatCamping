{{--
    Lapisan punggung gunung berkabut: makin jauh makin pucat dan kebiruan (perspektif udara).
    Lapisan terdepan berwarna sama dengan latar di bawahnya, jadi foto/bagian di atasnya "luruh" ke halaman.
    Dekoratif saja (aria-hidden).
--}}
@props(['base' => 'var(--color-mist)'])
<svg {{ $attributes->merge(['class' => 'block w-full']) }} viewBox="0 0 1440 200" preserveAspectRatio="none" aria-hidden="true" focusable="false">
    <path d="M0 120 L120 86 L210 104 L330 58 L450 98 L560 70 L690 112 L820 64 L940 92 L1060 50 L1190 96 L1310 72 L1440 100 V200 H0 Z" fill="var(--color-fog)" opacity=".75"/>
    <path d="M0 150 L140 112 L260 138 L390 100 L520 140 L640 116 L780 150 L900 108 L1030 142 L1160 112 L1300 146 L1440 122 V200 H0 Z" fill="var(--color-sage)" opacity=".55"/>
    <path d="M0 178 L160 150 L300 170 L460 142 L610 174 L760 152 L920 178 L1080 150 L1240 172 L1440 154 V200 H0 Z" fill="{{ $base }}"/>
</svg>

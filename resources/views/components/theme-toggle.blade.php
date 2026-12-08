{{--
    Toggle dua keadaan: beralih ke kebalikan tema yang sedang tampil; jika sama dengan tema sistem,
    pilihan dihapus dan situs kembali mengikuti sistem. Ikon yang tampil diatur CSS, bukan JS.
--}}
<button type="button" data-theme-toggle {{ $attributes->merge(['class' => 'btn btn-ghost btn-sm h-11 w-11 shrink-0 px-0']) }}>
    <span class="theme-show-light items-center">
        <svg viewBox="0 0 24 24" class="h-5 w-5" aria-hidden="true"><path fill="currentColor" d="M20.7 14.6A8.5 8.5 0 0 1 9.4 3.3a.6.6 0 0 0-.8-.7A9.7 9.7 0 1 0 21.4 15.4a.6.6 0 0 0-.7-.8Z"/></svg>
        <span class="sr-only">Ganti ke mode gelap</span>
    </span>
    <span class="theme-show-dark items-center">
        <svg viewBox="0 0 24 24" class="h-5 w-5" aria-hidden="true"><circle cx="12" cy="12" r="4.5" fill="currentColor"/><path stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M12 2v2.2M12 19.8V22M4.9 4.9l1.6 1.6M17.5 17.5l1.6 1.6M2 12h2.2M19.8 12H22M4.9 19.1l1.6-1.6M17.5 6.5l1.6-1.6"/></svg>
        <span class="sr-only">Ganti ke mode terang</span>
    </span>
</button>

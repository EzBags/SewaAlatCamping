{{--
    Skema warna: default mengikuti sistem. Script inline ini HANYA mencegah kedipan tema salah
    dengan menerapkan pilihan tersimpan sebelum halaman dirender (pedoman dark-mode-toggle).
--}}
<meta name="color-scheme" content="light dark">
<script>try{var s=localStorage.getItem('color-scheme');if(s==='light'||s==='dark')document.querySelector('meta[name="color-scheme"]').content=s}catch(e){}</script>
<meta name="theme-color" media="(prefers-color-scheme: light)" content="#f5f8f4">
<meta name="theme-color" media="(prefers-color-scheme: dark)" content="#0f1a17">
